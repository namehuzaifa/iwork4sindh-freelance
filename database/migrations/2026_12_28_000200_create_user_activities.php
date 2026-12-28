<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('action', 60)->index();
            $table->string('description', 500);
            $table->nullableMorphs('subject');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->index();
            $table->index(['user_id', 'id']);
        });

        try {
            $this->addWhatIsKnown();
        } catch (Throwable $e) {
            report($e); // the log then starts empty, which is no reason to stop an update of the website
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_activities');
    }

    /** What happened before this table existed, as far as the other tables remember it. Logins from before are not known. */
    private function addWhatIsKnown(): void
    {
        $title = "json_unquote(json_extract(e.data, '$.title'))";
        $parts = [
            ["select u.id as user_id, 'account.signed_up' as action, concat('Signed up as a ', u.role) as description, null as subject_type, null as subject_id, u.created_at as created_at from users u where u.email_verified_at is not null"],
            ["select p.user_id, if(p.service_id is null, 'project.posted', 'service.ordered'), concat(if(p.service_id is null, 'Posted the project “', 'Ordered “'), p.title, '”'), ?, p.id, p.created_at from projects p", 'App\Models\Project'],
            ["select b.user_id, 'bid.sent', concat('Sent a bid on “', p.title, '”'), ?, b.id, b.created_at from proposals b join projects p on p.id = b.project_id", 'App\Models\Proposal'],
            ["select b.user_id, 'bid.withdrawn', concat('Withdrew the bid on “', p.title, '”'), ?, b.id, b.withdrawn_at from proposals b join projects p on p.id = b.project_id where b.withdrawn_at is not null", 'App\Models\Proposal'],
            ["select e.user_id, concat('contract.', e.type), concat(case e.type
                when 'hired' then 'Hired a freelancer for' when 'started' then 'Accepted the offer for'
                when 'submitted' then concat('Submitted “', {$title}, '” for review in') when 'changes' then concat('Asked for changes to “', {$title}, '” in')
                when 'approved' then concat('Approved “', {$title}, '” in') when 'files' then 'Shared files in'
                when 'ended' then 'Ended the contract' else 'Left feedback for' end, ' “', c.title, '”'), ?, c.id, e.created_at
                from contract_events e join contracts c on c.id = e.contract_id where e.user_id is not null", 'App\Models\Contract'],
            ["select s.user_id, 'service.created', concat('Added the service “', s.title, '”'), ?, s.id, s.created_at from services s", 'App\Models\Service'],
            ["select r.user_id, 'report.sent', concat('Reported a problem on “', c.title, '”'), ?, r.id, r.created_at from contract_reports r join contracts c on c.id = r.contract_id", 'App\Models\ContractReport'],
        ];
        DB::insert('insert into user_activities (user_id, action, description, subject_type, subject_id, created_at) select user_id, action, left(description, 490), subject_type, subject_id, created_at from ('
            .implode(' union all ', array_column($parts, 0)).') as known where description is not null and created_at is not null order by created_at', array_column($parts, 1));
    }
};
