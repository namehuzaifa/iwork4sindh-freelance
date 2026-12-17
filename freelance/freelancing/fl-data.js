/* ==========================================================================
   iWork4Sindh Freelancing — sample data (UI prototype)
   Global marketplace: countries + cities, CNIC or Passport, USD / EUR / PKR.
   Amounts are information only — there is NO payment processing
   (no wallet, escrow, withdraw, invoices or payment gateway).
   ========================================================================== */
window.FL = window.FL || {};

/* ---------- Currencies (indicative demo rates, base = PKR) ---------- */
FL.currencies = {
  PKR: { symbol: 'Rs', label: 'Pakistani Rupee', perPKR: 1 },
  USD: { symbol: '$', label: 'US Dollar', perPKR: 1 / 280 },
  EUR: { symbol: '€', label: 'Euro', perPKR: 1 / 300 },
};

/* City suggestions are derived from GeoNames cities500 (CC BY 4.0); see fl-city-attribution.txt. */
/* ---------- Countries → cities, dial code, accepted ID documents ---------- */
FL.countries = [
  { code: 'PK', name: 'Pakistan', dial: '+92', ids: ['cnic', 'passport'], cities: ['Karachi', 'Lahore', 'Islamabad', 'Hyderabad', 'Sukkur', 'Larkana', 'Mirpurkhas', 'Nawabshah', 'Rawalpindi', 'Faisalabad', 'Multan', 'Peshawar', 'Quetta', 'Sialkot', 'Gujranwala'] },
  { code: 'AE', name: 'United Arab Emirates', dial: '+971', ids: ['passport'], cities: ['Dubai', 'Abu Dhabi', 'Sharjah', 'Ajman', 'Ras Al Khaimah'] },
  { code: 'SA', name: 'Saudi Arabia', dial: '+966', ids: ['passport'], cities: ['Riyadh', 'Jeddah', 'Dammam', 'Makkah', 'Madinah'] },
  { code: 'QA', name: 'Qatar', dial: '+974', ids: ['passport'], cities: ['Doha', 'Al Rayyan', 'Al Wakrah'] },
  { code: 'OM', name: 'Oman', dial: '+968', ids: ['passport'], cities: ['Muscat', 'Salalah', 'Sohar'] },
  { code: 'KW', name: 'Kuwait', dial: '+965', ids: ['passport'], cities: ['Kuwait City', 'Hawalli', 'Salmiya'] },
  { code: 'BH', name: 'Bahrain', dial: '+973', ids: ['passport'], cities: ['Manama', 'Riffa', 'Muharraq'] },
  { code: 'GB', name: 'United Kingdom', dial: '+44', ids: ['passport'], cities: ['London', 'Manchester', 'Birmingham', 'Bradford', 'Glasgow', 'Leeds'] },
  { code: 'US', name: 'United States', dial: '+1', ids: ['passport'], cities: ['New York', 'Houston', 'Chicago', 'Los Angeles', 'San Francisco', 'Dallas'] },
  { code: 'CA', name: 'Canada', dial: '+1', ids: ['passport'], cities: ['Toronto', 'Mississauga', 'Vancouver', 'Calgary', 'Montreal'] },
  { code: 'DE', name: 'Germany', dial: '+49', ids: ['passport'], cities: ['Berlin', 'Munich', 'Frankfurt', 'Hamburg', 'Cologne'] },
  { code: 'FR', name: 'France', dial: '+33', ids: ['passport'], cities: ['Paris', 'Lyon', 'Marseille', 'Toulouse'] },
  { code: 'IT', name: 'Italy', dial: '+39', ids: ['passport'], cities: ['Rome', 'Milan', 'Naples', 'Turin'] },
  { code: 'ES', name: 'Spain', dial: '+34', ids: ['passport'], cities: ['Madrid', 'Barcelona', 'Valencia', 'Seville'] },
  { code: 'NL', name: 'Netherlands', dial: '+31', ids: ['passport'], cities: ['Amsterdam', 'Rotterdam', 'The Hague', 'Utrecht'] },
  { code: 'IE', name: 'Ireland', dial: '+353', ids: ['passport'], cities: ['Dublin', 'Cork', 'Galway'] },
  { code: 'SE', name: 'Sweden', dial: '+46', ids: ['passport'], cities: ['Stockholm', 'Gothenburg', 'Malmö'] },
  { code: 'NO', name: 'Norway', dial: '+47', ids: ['passport'], cities: ['Oslo', 'Bergen'] },
  { code: 'TR', name: 'Turkey', dial: '+90', ids: ['passport'], cities: ['Istanbul', 'Ankara', 'Izmir'] },
  { code: 'MY', name: 'Malaysia', dial: '+60', ids: ['passport'], cities: ['Kuala Lumpur', 'Penang', 'Johor Bahru'] },
  { code: 'SG', name: 'Singapore', dial: '+65', ids: ['passport'], cities: ['Singapore'] },
  { code: 'AU', name: 'Australia', dial: '+61', ids: ['passport'], cities: ['Sydney', 'Melbourne', 'Brisbane', 'Perth'] },
  { code: 'NZ', name: 'New Zealand', dial: '+64', ids: ['passport'], cities: ['Auckland', 'Wellington', 'Christchurch'] },
  { code: 'CN', name: 'China', dial: '+86', ids: ['passport'], cities: ['Beijing', 'Shanghai', 'Guangzhou', 'Shenzhen'] },
  { code: 'JP', name: 'Japan', dial: '+81', ids: ['passport'], cities: ['Tokyo', 'Osaka', 'Yokohama'] },
  { code: 'IN', name: 'India', dial: '+91', ids: ['passport'], cities: ['Mumbai', 'Delhi', 'Bengaluru', 'Hyderabad', 'Chennai'] },
  { code: 'BD', name: 'Bangladesh', dial: '+880', ids: ['passport'], cities: ['Dhaka', 'Chittagong', 'Sylhet'] },
  { code: 'LK', name: 'Sri Lanka', dial: '+94', ids: ['passport'], cities: ['Colombo', 'Kandy', 'Galle'] },
  { code: 'AF', name: 'Afghanistan', dial: '+93', ids: ['passport'], cities: ['Kabul', 'Herat', 'Kandahar'] },
  { code: 'EG', name: 'Egypt', dial: '+20', ids: ['passport'], cities: ['Cairo', 'Alexandria', 'Giza'] },
  { code: 'ZA', name: 'South Africa', dial: '+27', ids: ['passport'], cities: ['Johannesburg', 'Cape Town', 'Durban'] },
  { code: 'NG', name: 'Nigeria', dial: '+234', ids: ['passport'], cities: ['Lagos', 'Abuja', 'Kano'] },
  { code: 'KE', name: 'Kenya', dial: '+254', ids: ['passport'], cities: ['Nairobi', 'Mombasa'] },
];
(function () {
  const known = new Set(FL.countries.map(country => country.code));
  IW.phoneCountries.forEach(country => {
    if (known.has(country.code)) return;
    FL.countries.push({
      code: country.code, name: country.name, dial: country.dial,
      ids: ['passport'], cities: [],
    });
  });
})();
let cityDataPromise;
FL.loadCityData = () => {
  if (FL.cityData) return Promise.resolve(FL.cityData);
  if (!cityDataPromise) {
    cityDataPromise = fetch(new URL('freelancing/cities.json', document.baseURI))
      .then(response => {
        if (!response.ok) throw new Error(`City suggestions could not be loaded (${response.status}).`);
        return response.json();
      })
      .then(data => {
        if (!data || typeof data !== 'object' || Array.isArray(data) ||
            Object.values(data).some(cities => !Array.isArray(cities) || cities.some(city => typeof city !== 'string'))) {
          throw new TypeError('The city suggestion data is invalid.');
        }
        FL.cityData = data;
        FL.countries.forEach(country => {
          if (Array.isArray(data[country.code])) country.cities = data[country.code];
        });
        return data;
      })
      .catch(error => {
        cityDataPromise = null;
        throw error;
      });
  }
  return cityDataPromise;
};
FL.idTypes = {
  cnic: { label: 'CNIC (Pakistan)', short: 'CNIC', placeholder: '42101-1234567-1', hint: '13 digits', sides: ['front', 'back'] },
  passport: { label: 'Passport', short: 'Passport', placeholder: 'AB1234567', hint: '6–9 letters and numbers', sides: ['photo page'] },
};

/* ---------- Categories ---------- */
FL.categories = [
  { slug: 'dev', name: 'Web, Mobile & Software Dev', icon: 'bi-code-slash', count: 412 },
  { slug: 'design', name: 'Design & Creative', icon: 'bi-palette', count: 356 },
  { slug: 'writing', name: 'Writing & Translation', icon: 'bi-translate', count: 288 },
  { slug: 'marketing', name: 'Digital Marketing', icon: 'bi-megaphone', count: 241 },
  { slug: 'admin', name: 'Admin & Customer Support', icon: 'bi-headset', count: 197 },
  { slug: 'video', name: 'Video & Animation', icon: 'bi-camera-reels', count: 164 },
  { slug: 'data', name: 'Data Science & AI', icon: 'bi-cpu', count: 118 },
  { slug: 'engineering', name: 'Engineering & Architecture', icon: 'bi-rulers', count: 96 },
  { slug: 'teaching', name: 'Teaching & Tutoring', icon: 'bi-mortarboard', count: 143 },
  { slug: 'consulting', name: 'Business & Consulting', icon: 'bi-briefcase', count: 87 },
];
FL.sizes = { small: 'Small', medium: 'Medium', large: 'Large' };
FL.levels = { entry: 'Entry level', intermediate: 'Intermediate', expert: 'Expert' };
FL.skillSuggestions = {
  dev: ['JavaScript', 'TypeScript', 'React', 'Vue.js', 'Angular', 'Svelte', 'Next.js', 'Node.js', 'Express.js', 'PHP', 'Laravel', 'Symfony', 'Python', 'Django', 'Flask', 'Java', 'Spring Boot', 'C#', '.NET', 'Ruby on Rails', 'Go', 'Rust', 'HTML', 'CSS', 'Tailwind CSS', 'Bootstrap', 'WordPress', 'Shopify', 'MySQL', 'PostgreSQL', 'MongoDB', 'REST APIs', 'GraphQL', 'Docker', 'AWS', 'Firebase', 'React Native', 'Flutter', 'Swift', 'Kotlin', 'QA Testing'],
  design: ['Graphic Design', 'Logo Design', 'Brand Identity', 'Adobe Photoshop', 'Adobe Illustrator', 'Figma', 'UI Design', 'UX Design', 'Web Design', 'Mobile App Design', 'Wireframing', 'Prototyping', 'Design Systems', 'Canva', 'InDesign', 'Packaging Design', 'Print Design', 'Presentation Design', 'Typography', 'Illustration', 'Icon Design', 'Motion Design', '3D Modeling', 'Interior Design', 'Fashion Design', 'Product Design'],
  writing: ['Content Writing', 'Copywriting', 'Technical Writing', 'SEO Writing', 'Blog Writing', 'Scriptwriting', 'Editing', 'Proofreading', 'Translation', 'Transcription', 'Localization', 'Research', 'Grant Writing', 'Email Writing', 'Creative Writing', 'Product Descriptions', 'Academic Writing', 'English', 'Arabic', 'Urdu', 'Sindhi', 'French', 'Spanish', 'German', 'Chinese'],
  marketing: ['SEO', 'Google Ads', 'Meta Ads', 'Social Media Marketing', 'Content Marketing', 'Email Marketing', 'Marketing Strategy', 'Google Analytics', 'Conversion Rate Optimization', 'Lead Generation', 'Influencer Marketing', 'TikTok Marketing', 'LinkedIn Marketing', 'Facebook Ads', 'Instagram Marketing', 'YouTube Marketing', 'Market Research', 'Brand Strategy', 'Public Relations', 'Affiliate Marketing', 'HubSpot', 'Mailchimp', 'E-commerce Marketing', 'PPC', 'Copywriting'],
  admin: ['Virtual Assistance', 'Data Entry', 'Customer Support', 'Email Management', 'Calendar Management', 'Project Coordination', 'CRM Management', 'Bookkeeping', 'Internet Research', 'Microsoft Excel', 'Google Sheets', 'Microsoft Office', 'Google Workspace', 'Chat Support', 'Phone Support', 'Order Processing', 'Travel Planning', 'Transcription', 'Recruiting', 'Document Formatting', 'Zendesk', 'Salesforce', 'QuickBooks', 'Social Media Management', 'Operations'],
  video: ['Video Editing', 'Adobe Premiere Pro', 'After Effects', 'DaVinci Resolve', 'Animation', '2D Animation', '3D Animation', 'Motion Graphics', 'Explainer Videos', 'Color Grading', 'Video Production', 'Storyboarding', 'Subtitling', 'YouTube Videos', 'Short-form Video', 'Podcast Editing', 'Sound Design', 'Visual Effects', 'Blender', 'Cinema 4D', 'Voice-over', 'Reels Editing', 'TikTok Videos', 'Screen Recording', 'Character Animation'],
  data: ['Python', 'SQL', 'Data Analysis', 'Data Visualization', 'Power BI', 'Tableau', 'Microsoft Excel', 'Google Sheets', 'Machine Learning', 'Deep Learning', 'Generative AI', 'Natural Language Processing', 'Data Engineering', 'ETL', 'Statistics', 'R', 'TensorFlow', 'PyTorch', 'Prompt Engineering', 'Computer Vision', 'Looker', 'BigQuery', 'Data Cleaning', 'Dashboard Design', 'Business Intelligence'],
  engineering: ['AutoCAD', 'Revit', 'SolidWorks', '3D Modeling', 'Architecture', 'Interior Design', 'Structural Engineering', 'Civil Engineering', 'MEP Design', 'Building Information Modeling', 'SketchUp', 'Lumion', 'Electrical Engineering', 'Mechanical Engineering', 'Product Design', 'Landscape Design', 'Construction Estimation', 'Engineering Drawing', 'STAAD.Pro', '3ds Max', 'Sustainable Design', 'HVAC', 'GIS', 'Urban Planning', 'Technical Drawing'],
  teaching: ['Online Tutoring', 'Lesson Planning', 'English Teaching', 'Mathematics', 'Science', 'Computer Science', 'IELTS Preparation', 'Curriculum Development', 'Educational Content', 'Test Preparation', 'Physics', 'Chemistry', 'Biology', 'Urdu Teaching', 'Arabic Teaching', 'Early Childhood Education', 'Special Education', 'Classroom Management', 'Instructional Design', 'E-learning', 'Language Teaching', 'Research Methods', 'Exam Preparation', 'Music Lessons', 'Study Skills'],
  consulting: ['Business Strategy', 'Business Analysis', 'Market Research', 'Financial Modeling', 'Financial Analysis', 'Business Plans', 'Management Consulting', 'Project Management', 'Product Management', 'HR Consulting', 'Operations Consulting', 'Startup Consulting', 'Risk Management', 'Process Improvement', 'Supply Chain', 'Sales Strategy', 'Customer Experience', 'Change Management', 'Fundraising', 'M&A Advisory', 'Pitch Decks', 'KPI Development', 'Leadership Coaching', 'Pricing Strategy', 'Sustainability Consulting'],
  default: ['Communication', 'Research', 'Project Management', 'Microsoft Office', 'Customer Service', 'Problem Solving', 'Teamwork', 'Writing', 'Data Entry', 'Presentation Skills'],
};

/* ---------- Clients ---------- */
FL.clients = {
  mehran: { id: 'mehran', name: 'Mehran Crafts', logo: '', city: 'Hyderabad', country: 'Pakistan', verified: true, rating: 4.7, reviews: 6, posted: 8, hireRate: 70, spent: { amt: 380000, cur: 'PKR' }, since: 'Aug 2025', industry: 'Textile / Handicrafts', size: '2 – 10 employees' },
  sjp: { id: 'sjp', name: 'SJP Pakistan', logo: 'assets/images/companies/sjp.png', city: 'Karachi', country: 'Pakistan', verified: true, rating: 4.9, reviews: 23, posted: 31, hireRate: 82, spent: { amt: 2600000, cur: 'PKR' }, since: 'Mar 2025' },
  sef: { id: 'sef', name: 'Sindh Education Foundation', logo: '', city: 'Karachi', country: 'Pakistan', verified: true, rating: 5.0, reviews: 9, posted: 12, hireRate: 91, spent: { amt: 1100000, cur: 'PKR' }, since: 'Jun 2025' },
  gulfmart: { id: 'gulfmart', name: 'GulfMart Trading LLC', logo: '', city: 'Dubai', country: 'United Arab Emirates', verified: true, rating: 4.8, reviews: 14, posted: 19, hireRate: 78, spent: { amt: 42000, cur: 'USD' }, since: 'Feb 2025' },
  brightlearn: { id: 'brightlearn', name: 'BrightLearn Ltd', logo: '', city: 'London', country: 'United Kingdom', verified: true, rating: 4.9, reviews: 11, posted: 15, hireRate: 80, spent: { amt: 27000, cur: 'EUR' }, since: 'Apr 2025' },
  careem: { id: 'careem', name: 'Careem', logo: 'assets/images/companies/careem.png', city: 'Karachi', country: 'Pakistan', verified: true, rating: 4.9, reviews: 18, posted: 22, hireRate: 85, spent: { amt: 5200000, cur: 'PKR' }, since: 'Feb 2025' },
  individual: { id: 'individual', name: 'Private client', logo: '', city: 'Toronto', country: 'Canada', verified: false, rating: 4.6, reviews: 3, posted: 4, hireRate: 60, spent: { amt: 900, cur: 'USD' }, since: 'Sep 2025' },
};

/* ---------- Projects (budget: fixed {amt} or hourly {min,max}, in the client's currency) ---------- */
FL.projects = [
  { id: 'p1', title: 'Build a bilingual (Sindhi/English) e-commerce website for handicrafts', client: 'mehran', category: 'dev',
    budget: { type: 'fixed', cur: 'PKR', amt: 120000 }, size: 'medium', duration: '1 to 3 months', level: 'intermediate', commitment: 'Less than 30 hrs/week', posted: '12 minutes ago', proposals: 'Less than 5', talentLocation: 'Worldwide', featured: true,
    skills: ['Laravel', 'Vue.js', 'Tailwind CSS', 'Sindhi Unicode', 'E-commerce'],
    summary: 'We sell handmade Ajrak, Rilli and pottery from Hyderabad. We need a modern, mobile-friendly online store with Sindhi and English language support, product catalogue, order enquiry form and an admin panel.' },
  { id: 'p2', title: 'Arabic & English product descriptions for an online store', client: 'gulfmart', category: 'writing',
    budget: { type: 'hourly', cur: 'USD', min: 8, max: 15 }, size: 'large', duration: '3 to 6 months', level: 'intermediate', commitment: 'Less than 30 hrs/week', posted: '1 hour ago', proposals: '10 to 15', talentLocation: 'Worldwide',
    skills: ['Arabic', 'English', 'Copywriting', 'SEO Writing', 'E-commerce'],
    summary: 'Write and translate 600 product descriptions for our UAE store. Native-level Arabic and strong English required. Product categories: home, kitchen and electronics.' },
  { id: 'p3', title: 'Social media campaign design for women skills programme', client: 'sjp', category: 'marketing',
    budget: { type: 'fixed', cur: 'PKR', amt: 45000 }, size: 'small', duration: 'Less than 1 month', level: 'intermediate', commitment: 'Less than 30 hrs/week', posted: '3 hours ago', proposals: '5 to 10', talentLocation: 'Pakistan only',
    skills: ['Social Media', 'Canva', 'Copywriting', 'Facebook Ads'],
    summary: 'Design 20 social posts, 4 reels and a content calendar for a women skills programme in Sindh. Urdu and English captions required.' },
  { id: 'p4', title: 'React Native developer for an e-learning mobile app', client: 'brightlearn', category: 'dev',
    budget: { type: 'hourly', cur: 'EUR', min: 20, max: 35 }, size: 'large', duration: 'More than 6 months', level: 'expert', commitment: 'More than 30 hrs/week', posted: '5 hours ago', proposals: '15 to 20', talentLocation: 'Worldwide', featured: true,
    skills: ['React Native', 'TypeScript', 'REST APIs', 'Firebase'],
    summary: 'Join our product team to build new learning features: offline lessons, quizzes and push notifications. Strong TypeScript and testing experience required. UK time-zone overlap of 4 hours.' },
  { id: 'p5', title: 'Translate teacher-training manuals from English to Sindhi and Urdu', client: 'sef', category: 'writing',
    budget: { type: 'fixed', cur: 'PKR', amt: 250000 }, size: 'large', duration: '3 to 6 months', level: 'expert', commitment: 'More than 30 hrs/week', posted: 'Yesterday', proposals: '10 to 15', talentLocation: 'Pakistan only',
    skills: ['Sindhi', 'Urdu', 'English', 'Translation', 'Proofreading'],
    summary: 'Translate and proofread 12 teacher-training manuals (approx. 600 pages). Accuracy and cultural fit for Sindh schools is essential.' },
  { id: 'p6', title: 'Explainer video (2 min) for a freelancing awareness campaign', client: 'sjp', category: 'video',
    budget: { type: 'fixed', cur: 'PKR', amt: 60000 }, size: 'small', duration: 'Less than 1 month', level: 'intermediate', commitment: 'Less than 30 hrs/week', posted: 'Yesterday', proposals: '5 to 10', talentLocation: 'Worldwide',
    skills: ['Motion Graphics', 'After Effects', 'Script Writing', 'Voice Over'],
    summary: 'Create a 2-minute animated explainer showing how youth can find freelance work. Script support available; Urdu voice-over required.' },
  { id: 'p7', title: 'Power BI dashboard for retail sales across GCC stores', client: 'gulfmart', category: 'data',
    budget: { type: 'fixed', cur: 'USD', amt: 1200 }, size: 'medium', duration: '1 to 3 months', level: 'expert', commitment: 'Less than 30 hrs/week', posted: '2 days ago', proposals: '5 to 10', talentLocation: 'Worldwide',
    skills: ['Power BI', 'SQL', 'Data Cleaning', 'Excel'],
    summary: 'Build an interactive dashboard for sales, inventory and returns across 14 stores in the UAE, Qatar and Oman. Data is in SQL Server.' },
  { id: 'p8', title: 'Logo and brand identity for a new bakery', client: 'individual', category: 'design',
    budget: { type: 'fixed', cur: 'USD', amt: 150 }, size: 'small', duration: 'Less than 1 month', level: 'entry', commitment: 'Less than 30 hrs/week', posted: '3 days ago', proposals: '10 to 15', talentLocation: 'Worldwide',
    skills: ['Logo Design', 'Branding', 'Illustrator'],
    summary: 'New bakery in Toronto needs a logo, colour palette, shop sign and packaging label.' },
];

/* Mehran Crafts' other (open) projects — the demo client account */
FL.projects.push(
  { id: 'p9', title: 'Product photography for Ajrak and Rilli collection', client: 'mehran', category: 'design',
    budget: { type: 'fixed', cur: 'PKR', amt: 35000 }, size: 'small', duration: 'Less than 1 month', level: 'intermediate', commitment: 'Less than 30 hrs/week', posted: '2 days ago', proposals: '10 to 15', talentLocation: 'Pakistan only',
    skills: ['Product Photography', 'Photo Editing', 'Lightroom'],
    summary: 'Photograph 80 handmade products on white background plus 10 lifestyle shots for our new online store. Studio in Hyderabad available.' },
  { id: 'p10', title: 'Instagram content and reels for winter sale', client: 'mehran', category: 'marketing',
    budget: { type: 'hourly', cur: 'PKR', min: 1200, max: 2000 }, size: 'small', duration: '1 to 3 months', level: 'entry', commitment: 'Less than 30 hrs/week', posted: '4 days ago', proposals: '5 to 10', talentLocation: 'Worldwide',
    skills: ['Instagram', 'Reels', 'Canva', 'Copywriting'],
    summary: 'Plan and design 3 posts and 2 reels per week for our winter sale. Urdu and English captions.' },
);

/* ---------- Freelancers ---------- */
FL.freelancers = [
  { id: 'ali', name: 'Ali Khan', title: 'Laravel & Vue.js Developer', city: 'Karachi', country: 'Pakistan', photo: '', rating: 4.8, reviews: 7, success: 96, projects: 9, badge: 'Rising Talent', available: true, response: 'within an hour',
    rate: { amt: 2000, cur: 'PKR' }, earned: { amt: 640000, cur: 'PKR' },
    skills: ['Laravel', 'PHP', 'Vue.js', 'MySQL', 'REST APIs'], category: 'dev', level: 'intermediate', languages: ['Urdu (Native)', 'Sindhi (Fluent)', 'English (Fluent)'],
    overview: 'I build fast, secure web applications with Laravel and Vue. BS Computer Science from Mehran UET with 2 years of professional and freelance experience.',
    portfolio: [
      { title: 'Ajrak e-commerce store', description: 'Bilingual online store for Sindhi handicrafts.' },
      { title: 'School data portal', description: 'A reporting dashboard for a school network.' },
      { title: 'Appointment booking app', description: 'A responsive booking experience for customers.' },
    ],
    experience: [{ title: 'Junior Developer', company: 'Software House', city: 'Karachi', country: 'Pakistan', from: '2024-01', to: '', current: true }],
    education: { school: 'Mehran UET, Jamshoro', degree: 'BS Computer Science', year: '2023' },
    certifications: [] },
  { id: 'ayesha', name: 'Ayesha K.', title: 'Full-Stack Laravel & Vue Developer', city: 'Karachi', country: 'Pakistan', photo: 'assets/images/banners/about-2.jpg', rating: 4.9, reviews: 38, success: 98, projects: 41, badge: 'Top Rated', available: true, response: 'within an hour',
    rate: { amt: 3000, cur: 'PKR' }, earned: { amt: 2400000, cur: 'PKR' },
    skills: ['Laravel', 'Vue.js', 'MySQL', 'REST APIs', 'Tailwind CSS'], category: 'dev', level: 'expert', languages: ['English (Fluent)', 'Urdu (Native)'],
    overview: 'I build fast, secure web applications with Laravel and Vue. 5+ years working with startups and public-sector projects.' },
  { id: 'bilal', name: 'Bilal M.', title: 'Sindhi / Urdu / English Translator', city: 'Hyderabad', country: 'Pakistan', photo: 'assets/images/banners/about-3.jpg', rating: 5.0, reviews: 52, success: 100, projects: 64, badge: 'Top Rated Plus', available: true, response: 'within a few hours',
    rate: { amt: 2000, cur: 'PKR' }, earned: { amt: 3100000, cur: 'PKR' },
    skills: ['Sindhi', 'Urdu', 'Translation', 'Proofreading', 'Transcription'], category: 'writing', level: 'expert', languages: ['Sindhi (Native)', 'Urdu (Fluent)', 'English (Fluent)'],
    overview: 'Professional translator with a Masters in Sindhi Literature. I translate education, legal and NGO material with cultural accuracy.' },
  { id: 'omar', name: 'Omar F.', title: 'Arabic Copywriter & Translator', city: 'Dubai', country: 'United Arab Emirates', photo: '', rating: 4.9, reviews: 31, success: 97, projects: 36, badge: 'Top Rated', available: true, response: 'within an hour',
    rate: { amt: 18, cur: 'USD' }, earned: { amt: 21000, cur: 'USD' },
    skills: ['Arabic', 'English', 'Copywriting', 'SEO Writing'], category: 'writing', level: 'expert', languages: ['Arabic (Native)', 'English (Fluent)'],
    overview: 'Bilingual copywriter for e-commerce brands across the GCC. Product copy that sells — in Arabic and English.' },
  { id: 'sana', name: 'Sana R.', title: 'Brand & Social Media Designer', city: 'Larkana', country: 'Pakistan', photo: '', rating: 4.8, reviews: 21, success: 95, projects: 26, badge: 'Rising Talent', available: true, response: 'within a day',
    rate: { amt: 1500, cur: 'PKR' }, earned: { amt: 650000, cur: 'PKR' },
    skills: ['Branding', 'Canva', 'Illustrator', 'Social Media', 'Logo Design'], category: 'design', level: 'intermediate', languages: ['Urdu (Native)', 'English (Fluent)'],
    overview: 'I help small businesses look professional online — logos, social posts and campaign creatives that convert.' },
  { id: 'hamza', name: 'Hamza A.', title: 'React Native & TypeScript Engineer', city: 'London', country: 'United Kingdom', photo: 'assets/images/banners/about-1.jpg', rating: 4.9, reviews: 17, success: 97, projects: 19, badge: 'Top Rated', available: false, response: 'within a few hours',
    rate: { amt: 40, cur: 'EUR' }, earned: { amt: 68000, cur: 'EUR' },
    skills: ['React Native', 'TypeScript', 'Firebase', 'Redux', 'Jest'], category: 'dev', level: 'expert', languages: ['English (Native)', 'Urdu (Conversational)'],
    overview: 'Mobile engineer shipping production apps used by 100k+ users. Clean architecture, tested code and clear communication.' },
  { id: 'zainab', name: 'Zainab S.', title: 'Data Analyst — Power BI & SQL', city: 'Sukkur', country: 'Pakistan', photo: '', rating: 4.7, reviews: 12, success: 93, projects: 14, badge: '', available: true, response: 'within a day',
    rate: { amt: 2200, cur: 'PKR' }, earned: { amt: 420000, cur: 'PKR' },
    skills: ['Power BI', 'SQL', 'Excel', 'Python', 'Data Cleaning'], category: 'data', level: 'intermediate', languages: ['Sindhi (Native)', 'Urdu (Fluent)', 'English (Fluent)'],
    overview: 'I turn messy spreadsheets into clear dashboards. Experience with education, health and retail datasets.' },
  { id: 'faraz', name: 'Faraz H.', title: 'Motion Graphics & Explainer Videos', city: 'Toronto', country: 'Canada', photo: '', rating: 4.8, reviews: 29, success: 96, projects: 33, badge: 'Top Rated', available: true, response: 'within an hour',
    rate: { amt: 25, cur: 'USD' }, earned: { amt: 38000, cur: 'USD' },
    skills: ['After Effects', 'Motion Graphics', 'Premiere Pro', 'Script Writing'], category: 'video', level: 'expert', languages: ['Urdu (Native)', 'English (Fluent)'],
    overview: 'Animated explainers, social reels and product videos. I handle script, storyboard, animation and Urdu/English voice-over.' },
];

/* ---------- Demo accounts (browser-local accounts are loaded by fl.js) ---------- */
FL.accounts = {
  freelancer: { id: 'ali', name: 'Ali Khan', ini: 'AK', email: 'ali.khan@demo.pk' },
  client: { id: 'mehran', name: 'Mehran Crafts', ini: 'MC', email: 'client@mehrancrafts.pk', contact: 'Ali Raza' },
};

/* ---------- Shared story: Mehran Crafts hired Ali Khan for project p1 ---------- */
FL.contract = {
  project: 'p1', client: 'mehran', freelancer: 'ali', type: 'fixed', cur: 'PKR', total: 120000, started: '10 Nov 2026', ends: '15 Dec 2026',
  milestones: [
    { title: 'Design & wireframes', desc: 'Homepage, product and enquiry page designs in Sindhi and English.', amt: 25000, due: '14 Nov 2026', status: 'approved' },
    { title: 'Product catalogue & Sindhi language', desc: 'Catalogue with categories, search and full Sindhi Unicode support.', amt: 35000, due: '22 Nov 2026', status: 'approved' },
    { title: 'Enquiry form & admin panel', desc: 'Customer enquiry flow, email notifications and admin dashboard.', amt: 35000, due: '5 Dec 2026', status: 'submitted' },
    { title: 'Testing & launch', desc: 'Cross-device testing, fixes and go-live on the client’s domain.', amt: 25000, due: '15 Dec 2026', status: 'pending' },
  ],
};
