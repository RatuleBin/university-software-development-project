(() => {
  'use strict';

  const DATA_KEY = 'campus-os-department-data-v1';
  const SESSION_KEY = 'campus-os-department-session-v1';
  const app = document.getElementById('app');
  const toastRegion = document.getElementById('toast-region');
  const today = dateToISO(new Date());

  const ICONS = {
    mark: '<path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5z"/><path d="m8 12 2.5 2.5L16.5 8.5"/>',
    grid: '<rect x="3.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.6"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.6"/>',
    users: '<path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20"/><circle cx="10" cy="7.5" r="3.5"/><path d="M17 4.3a3.5 3.5 0 0 1 0 6.8M20 20v-1.5a3.5 3.5 0 0 0-2.7-3.4"/>',
    book: '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21z"/><path d="M4 5.5v13A2.5 2.5 0 0 1 6.5 16H20M8 7h8M8 10h7"/>',
    calendar: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01"/>',
    award: '<circle cx="12" cy="8" r="5"/><path d="m8.2 12-1.3 9 5.1-2.8 5.1 2.8-1.3-9"/><path d="m10 8 1.3 1.3L14.5 6"/>',
    credit: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>',
    folder: '<path d="M3 6.5A1.5 1.5 0 0 1 4.5 5H10l2 2h7.5A1.5 1.5 0 0 1 21 8.5v9a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 17.5z"/><path d="M3 9h18"/>',
    search: '<circle cx="10.8" cy="10.8" r="6.4"/><path d="m16 16 4.2 4.2"/>',
    bell: '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    chevron: '<path d="m9 18 6-6-6-6"/>',
    arrow: '<path d="M5 12h14M13 6l6 6-6 6"/>',
    check: '<path d="m5 12 4 4L19 6"/>',
    close: '<path d="m6 6 12 12M18 6 6 18"/>',
    edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4z"/>',
    trash: '<path d="M3 6h18M8 6V4h8v2m3 0-.8 14H5.8L5 6m4 4v6m6-6v6"/>',
    eye: '<path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    spark: '<path d="m12 3 1.7 5.3L19 10l-5.3 1.7L12 17l-1.7-5.3L5 10l5.3-1.7z"/><path d="m19 16 .8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8z"/>',
    logout: '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>',
    print: '<path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v7H6zM18 12h.01"/>',
    pin: '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
    chart: '<path d="M4 19V5M4 19h17"/><path d="m7 15 4-4 3 2 6-7"/><path d="M17 6h3v3"/>',
    mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
    phone: '<path d="M5 3h4l2 5-2.5 1.5a15 15 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2Z"/>',
    help: '<circle cx="12" cy="12" r="9"/><path d="M9.6 9a2.5 2.5 0 1 1 4.6 1.3c-.9 1.1-2.2 1.3-2.2 3.2M12 17.4h.01"/>',
    cap: '<path d="m2 9 10-5 10 5-10 5z"/><path d="M6 11v5c3.5 3 8.5 3 12 0v-5M22 9v6"/>',
    receipt: '<path d="M5 3h14v18l-3-2-4 2-4-2-3 2z"/><path d="M8 8h8M8 12h8M8 16h3"/>',
    filter: '<path d="M4 6h16M7 12h10m-7 6h4"/><circle cx="8" cy="6" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="11" cy="18" r="1.5"/>'
  };

  function icon(name, size = 17) {
    return `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[name] || ICONS.grid}</svg>`;
  }

  function dateToISO(date) {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
  }

  function offsetDate(offset) {
    const d = new Date();
    d.setDate(d.getDate() + offset);
    return dateToISO(d);
  }

  function makeId(prefix) {
    return `${prefix}-${Date.now().toString(36).toUpperCase()}-${Math.random().toString(36).slice(2, 6).toUpperCase()}`;
  }

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (char) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[char]);
  }

  function initials(name) {
    return String(name || '?').trim().split(/\s+/).slice(0, 2).map((part) => part[0] || '').join('').toUpperCase();
  }

  function formatDate(value, options = {}) {
    if (!value) return '—';
    const date = new Date(`${value}T00:00:00`);
    if (Number.isNaN(date.getTime())) return escapeHtml(value);
    return date.toLocaleDateString('en-BD', options.day ? options : { day: '2-digit', month: 'short', year: 'numeric' });
  }

  function money(amount) {
    return `৳${Number(amount || 0).toLocaleString('en-BD', { maximumFractionDigits: 0 })}`;
  }

  function formatTime(value) {
    if (!value) return '—';
    const [hourText, minute = '00'] = String(value).split(':');
    const hour = Number(hourText);
    return `${hour % 12 || 12}:${minute} ${hour >= 12 ? 'PM' : 'AM'}`;
  }

  function gradeFor(score) {
    const n = Number(score);
    if (n >= 80) return 'A';
    if (n >= 75) return 'A-';
    if (n >= 70) return 'B+';
    if (n >= 65) return 'B';
    if (n >= 60) return 'B-';
    if (n >= 55) return 'C+';
    if (n >= 50) return 'C';
    if (n >= 45) return 'D';
    return 'F';
  }

  function gradePoints(grade) {
    return ({ A: 4, 'A-': 3.7, 'B+': 3.3, B: 3, 'B-': 2.7, 'C+': 2.3, C: 2, D: 1, F: 0 })[grade] ?? 0;
  }

  function seedData() {
    const department = {
      name: 'Department of Computer Science & Engineering', shortName: 'CSE',
      campus: 'Savar Campus', building: 'Academic Block, Level 4', office: 'Room 402',
      head: 'Dr. Ayesha Rahman', email: 'cse.office@campus.edu', phone: '+880 2 7788 4100',
      vision: 'To develop thoughtful computing professionals through rigorous teaching, research and service.'
    };
    const students = [
      { id: 'STU-24001', name: 'Nabila Khan', email: 'nabila@campus.edu', program: 'BSc Computer Science & Engineering', department: department.shortName, semester: 5, phone: '+880 1712-345678', status: 'Active', gpa: 3.78 },
      { id: 'STU-24002', name: 'Imran Hossain', email: 'imran@campus.edu', program: 'BSc Computer Science & Engineering', department: department.shortName, semester: 5, phone: '+880 1812-556677', status: 'Active', gpa: 3.52 },
      { id: 'STU-24003', name: 'Samia Rahman', email: 'samia@campus.edu', program: 'BSc Computer Science & Engineering', department: department.shortName, semester: 4, phone: '+880 1911-234567', status: 'Active', gpa: 3.84 },
      { id: 'STU-24004', name: 'Rafi Ahmed', email: 'rafi@campus.edu', program: 'BSc Computer Science & Engineering', department: department.shortName, semester: 3, phone: '+880 1610-998877', status: 'Active', gpa: 3.26 },
      { id: 'STU-24005', name: 'Farzana Islam', email: 'farzana@campus.edu', program: 'MSc Computer Science & Engineering', department: department.shortName, semester: 2, phone: '+880 1711-786543', status: 'Active', gpa: 3.68 },
      { id: 'STU-24006', name: 'Tanvir Hasan', email: 'tanvir@campus.edu', program: 'BSc Computer Science & Engineering', department: department.shortName, semester: 5, phone: '+880 1819-445566', status: 'Active', gpa: 3.41 },
      { id: 'STU-24007', name: 'Nusrat Jahan', email: 'nusrat@campus.edu', program: 'MSc Computer Science & Engineering', department: department.shortName, semester: 2, phone: '+880 1512-889900', status: 'Active', gpa: 3.91 },
      { id: 'STU-24008', name: 'Adnan Chowdhury', email: 'adnan@campus.edu', program: 'BSc Computer Science & Engineering', department: department.shortName, semester: 4, phone: '+880 1715-112233', status: 'Inactive', gpa: 3.12 }
    ];
    const faculty = [
      { id: 'FAC-001', name: 'Dr. Ayesha Rahman', title: 'Department Head · Professor', email: 'ayesha.rahman@campus.edu', phone: '+880 1713-221100', type: 'Faculty', office: 'CSE 401', status: 'Active' },
      { id: 'FAC-002', name: 'Farhan Ahmed', title: 'Senior Lecturer', email: 'farhan.ahmed@campus.edu', phone: '+880 1813-446677', type: 'Faculty', office: 'CSE 408', status: 'Active' },
      { id: 'FAC-003', name: 'Samira Chowdhury', title: 'Assistant Professor', email: 'samira.chowdhury@campus.edu', phone: '+880 1913-557788', type: 'Faculty', office: 'CSE 406', status: 'Active' },
      { id: 'FAC-004', name: 'Tariq Hasan', title: 'Lecturer', email: 'tariq.hasan@campus.edu', phone: '+880 1613-992288', type: 'Faculty', office: 'CSE 405', status: 'Active' },
      { id: 'STF-001', name: 'Mizanur Rahman', title: 'Computer Lab Coordinator', email: 'mizanur.rahman@campus.edu', phone: '+880 1719-663322', type: 'Staff', office: 'CSE Lab 2', status: 'Active' }
    ];
    const programs = [
      { id: 'PRG-001', name: 'BSc Computer Science & Engineering', level: 'Undergraduate', duration: '4 years', credits: 144, status: 'Active', coordinator: 'Dr. Ayesha Rahman' },
      { id: 'PRG-002', name: 'MSc Computer Science & Engineering', level: 'Graduate', duration: '2 years', credits: 36, status: 'Active', coordinator: 'Samira Chowdhury' },
      { id: 'PRG-003', name: 'Postgraduate Diploma in Data Analytics', level: 'Diploma', duration: '1 year', credits: 30, status: 'Planning', coordinator: 'Farhan Ahmed' }
    ];
    const courses = [
      { code: 'CSE-320', title: 'Database Systems', teacher: 'Farhan Ahmed', schedule: 'Sun · 10:00 AM', credits: 3, department: 'CSE', studentIds: students.slice(0, 6).map((s) => s.id) },
      { code: 'CSE-341', title: 'Software Engineering', teacher: 'Farhan Ahmed', schedule: 'Tue · 11:30 AM', credits: 3, department: 'CSE', studentIds: [students[0].id, students[1].id, students[3].id, students[5].id, students[7].id] },
      { code: 'CSE-330', title: 'Data Structures & Algorithms', teacher: 'Samira Chowdhury', schedule: 'Mon · 09:00 AM', credits: 3, department: 'CSE', studentIds: [students[0].id, students[1].id, students[2].id, students[3].id, students[5].id, students[6].id] },
      { code: 'CSE-412', title: 'Artificial Intelligence', teacher: 'Samira Chowdhury', schedule: 'Wed · 01:00 PM', credits: 3, department: 'CSE', studentIds: [students[0].id, students[2].id, students[4].id, students[6].id] },
      { code: 'CSE-225', title: 'Computer Networks', teacher: 'Tariq Hasan', schedule: 'Thu · 10:30 AM', credits: 3, department: 'CSE', studentIds: [students[0].id, students[2].id, students[4].id, students[5].id, students[7].id] }
    ];
    const attendance = [];
    courses.slice(0, 3).forEach((course, cIndex) => {
      course.studentIds.forEach((studentId, sIndex) => {
        for (let day = 0; day >= -4; day -= 1) {
          const score = (sIndex * 3 + Math.abs(day) + cIndex) % 11;
          const status = score === 0 ? 'absent' : (score === 4 ? 'late' : 'present');
          attendance.push({ id: makeId('ATT'), studentId, courseCode: course.code, date: offsetDate(day), status });
        }
      });
    });
    const results = [
      { id: 'RES-001', studentId: students[0].id, courseCode: 'CSE-320', term: 'Fall 2026', score: 86, grade: 'A' },
      { id: 'RES-002', studentId: students[0].id, courseCode: 'CSE-341', term: 'Fall 2026', score: 78, grade: 'A-' },
      { id: 'RES-003', studentId: students[0].id, courseCode: 'CSE-330', term: 'Fall 2026', score: 73, grade: 'B+' },
      { id: 'RES-004', studentId: students[0].id, courseCode: 'CSE-412', term: 'Spring 2026', score: 81, grade: 'A' },
      { id: 'RES-005', studentId: students[1].id, courseCode: 'CSE-320', term: 'Fall 2026', score: 77, grade: 'A-' },
      { id: 'RES-006', studentId: students[2].id, courseCode: 'CSE-330', term: 'Fall 2026', score: 89, grade: 'A' },
      { id: 'RES-007', studentId: students[4].id, courseCode: 'CSE-412', term: 'Fall 2026', score: 74, grade: 'B+' },
      { id: 'RES-008', studentId: students[5].id, courseCode: 'CSE-341', term: 'Fall 2026', score: 68, grade: 'B' }
    ];
    const payments = [
      { id: 'PAY-001', studentId: students[0].id, description: 'Fall semester tuition', amount: 28500, dueDate: offsetDate(-12), status: 'Paid', paidDate: offsetDate(-15) },
      { id: 'PAY-002', studentId: students[0].id, description: 'Department laboratory fee', amount: 4500, dueDate: offsetDate(8), status: 'Pending' },
      { id: 'PAY-003', studentId: students[1].id, description: 'Fall semester tuition', amount: 28500, dueDate: offsetDate(6), status: 'Pending' },
      { id: 'PAY-004', studentId: students[2].id, description: 'Project and activity fee', amount: 3200, dueDate: offsetDate(-3), status: 'Overdue' },
      { id: 'PAY-005', studentId: students[3].id, description: 'Fall semester tuition', amount: 28500, dueDate: offsetDate(12), status: 'Pending' },
      { id: 'PAY-006', studentId: students[4].id, description: 'Graduate semester tuition', amount: 28500, dueDate: offsetDate(-30), status: 'Paid', paidDate: offsetDate(-32) },
      { id: 'PAY-007', studentId: students[5].id, description: 'Examination fee', amount: 1800, dueDate: offsetDate(15), status: 'Pending' },
      { id: 'PAY-008', studentId: students[6].id, description: 'Graduate semester tuition', amount: 28500, dueDate: offsetDate(3), status: 'Pending' }
    ];
    const timetable = [
      { id: 'TIM-001', courseCode: 'CSE-320', day: 'Sunday', start: '10:00', end: '11:30', room: 'CSE Lab 1', teacher: 'Farhan Ahmed' },
      { id: 'TIM-002', courseCode: 'CSE-341', day: 'Tuesday', start: '11:30', end: '13:00', room: 'Room 405', teacher: 'Farhan Ahmed' },
      { id: 'TIM-003', courseCode: 'CSE-330', day: 'Monday', start: '09:00', end: '10:30', room: 'Room 402', teacher: 'Samira Chowdhury' },
      { id: 'TIM-004', courseCode: 'CSE-412', day: 'Wednesday', start: '13:00', end: '14:30', room: 'AI Lab', teacher: 'Samira Chowdhury' },
      { id: 'TIM-005', courseCode: 'CSE-225', day: 'Thursday', start: '10:30', end: '12:00', room: 'Room 408', teacher: 'Tariq Hasan' },
      { id: 'TIM-006', courseCode: 'CSE-320', day: 'Wednesday', start: '09:00', end: '10:30', room: 'CSE Lab 1', teacher: 'Farhan Ahmed' }
    ];
    const budget = [
      { id: 'BUD-001', category: 'Teaching & learning', description: 'Semester lab supplies and consumables', allocated: 480000, spent: 296500, period: 'FY 2026', status: 'Active' },
      { id: 'BUD-002', category: 'Research', description: 'Faculty research and conference support', allocated: 350000, spent: 218000, period: 'FY 2026', status: 'Active' },
      { id: 'BUD-003', category: 'Equipment', description: 'Workstations and networking equipment', allocated: 620000, spent: 410000, period: 'FY 2026', status: 'Active' },
      { id: 'BUD-004', category: 'Student activities', description: 'CSE project showcase funding request', allocated: 90000, spent: 0, period: 'FY 2026', status: 'Pending approval' }
    ];
    const resources = [
      { id: 'AST-001', name: 'Programming workstations', category: 'Computer equipment', location: 'CSE Lab 1', quantity: 32, condition: 'Good' },
      { id: 'AST-002', name: 'Cisco network training rack', category: 'Networking lab', location: 'CSE Lab 2', quantity: 4, condition: 'Good' },
      { id: 'AST-003', name: 'Projector and lecture display', category: 'Teaching equipment', location: 'Room 402', quantity: 3, condition: 'Service due' },
      { id: 'AST-004', name: 'Research GPU workstations', category: 'Research equipment', location: 'Research Lab', quantity: 8, condition: 'Good' }
    ];
    const notices = [
      { id: 'NOT-001', title: 'Fall 2026 project proposal submission', category: 'Academic', date: offsetDate(5), content: 'Submit your capstone and project proposals to the department office by 4:00 PM. Include supervisor preference and a one-page abstract.', author: 'Department Office', status: 'Published' },
      { id: 'NOT-002', title: 'CSE student project showcase', category: 'Event', date: offsetDate(12), content: 'The semester project showcase will take place in the main seminar hall. Project teams should confirm their demo slot with the coordinator.', author: 'Dr. Ayesha Rahman', status: 'Published' },
      { id: 'NOT-003', title: 'Research seminar: Responsible AI', category: 'Research', date: offsetDate(18), content: 'Faculty and students are invited to a research seminar on responsible AI systems and emerging applications.', author: 'Samira Chowdhury', status: 'Published' }
    ];
    return { department, faculty, programs, students, courses, timetable, attendance, results, payments, budget, resources, notices };
  }

  function loadData() {
    try {
      const raw = localStorage.getItem(DATA_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && parsed.department && Array.isArray(parsed.students) && Array.isArray(parsed.courses) && Array.isArray(parsed.faculty) && Array.isArray(parsed.programs) && Array.isArray(parsed.timetable) && Array.isArray(parsed.budget) && Array.isArray(parsed.resources) && Array.isArray(parsed.notices)) return parsed;
      }
    } catch (_) { /* restore a clean sample if local storage is unavailable or invalid */ }
    const seeded = seedData();
    persistData(seeded);
    return seeded;
  }

  function persistData(data = db) {
    try { localStorage.setItem(DATA_KEY, JSON.stringify(data)); } catch (_) { /* app remains usable for this tab */ }
  }

  let db = loadData();
  const DEMO_USERS = {
    admin: { email: 'admin@campus.edu', password: 'admin123', role: 'admin', name: 'Dr. Ayesha Rahman' },
    teacher: { email: 'teacher@campus.edu', password: 'teacher123', role: 'teacher', name: 'Farhan Ahmed' },
    student: { email: 'nabila@campus.edu', password: 'student123', role: 'student', name: 'Nabila Khan', studentId: 'STU-24001' }
  };
  let session = readSession();
  let route = 'dashboard';
  let attendanceCourse = '';
  let attendanceDate = today;
  let loginError = '';

  function readSession() {
    try {
      const saved = JSON.parse(localStorage.getItem(SESSION_KEY) || 'null');
      if (saved && DEMO_USERS[saved.role] && saved.email === DEMO_USERS[saved.role].email) return saved;
    } catch (_) { /* ignore stale session */ }
    return null;
  }

  const NAV = {
    admin: [
      ['dashboard', 'Overview', 'grid'], ['department', 'Department profile', 'folder'], ['faculty', 'Faculty & staff', 'users'],
      ['students', 'Students', 'users'], ['programs', 'Programs', 'cap'], ['courses', 'Courses', 'book'],
      ['timetable', 'Timetable', 'calendar'], ['attendance', 'Attendance', 'calendar'], ['results', 'Results', 'award'],
      ['budget', 'Budget & resources', 'credit'], ['notices', 'Notices & events', 'bell'], ['payments', 'Student fees', 'receipt'], ['records', 'Academic records', 'folder']
    ],
    teacher: [
      ['dashboard', 'Overview', 'grid'], ['department', 'Department profile', 'folder'], ['faculty', 'Faculty directory', 'users'],
      ['students', 'Class roster', 'users'], ['programs', 'Programs', 'cap'], ['courses', 'Courses', 'book'],
      ['timetable', 'Timetable', 'calendar'], ['attendance', 'Attendance', 'calendar'], ['results', 'Results', 'award'],
      ['notices', 'Notices & events', 'bell'], ['records', 'Academic records', 'folder']
    ],
    student: [
      ['dashboard', 'Overview', 'grid'], ['department', 'Department profile', 'folder'], ['programs', 'Programs', 'cap'],
      ['courses', 'My courses', 'book'], ['timetable', 'Timetable', 'calendar'], ['attendance', 'Attendance', 'calendar'],
      ['results', 'Results', 'award'], ['notices', 'Notices & events', 'bell'], ['payments', 'Student fees', 'receipt'], ['records', 'Academic records', 'folder']
    ]
  };

  function activeStudent() {
    return db.students.find((student) => student.id === session?.studentId) || db.students[0];
  }

  function coursesForUser() {
    if (!session) return [];
    if (session.role === 'teacher') return db.courses.filter((course) => course.teacher === session.name);
    if (session.role === 'student') return db.courses.filter((course) => course.studentIds?.includes(activeStudent().id));
    return db.courses;
  }

  function studentById(id) { return db.students.find((student) => student.id === id); }
  function courseByCode(code) { return db.courses.find((course) => course.code === code); }

  function attendanceRate(studentId) {
    const records = db.attendance.filter((item) => item.studentId === studentId);
    if (!records.length) return 0;
    const attended = records.filter((item) => item.status === 'present' || item.status === 'late').length;
    return Math.round((attended / records.length) * 100);
  }

  function unpaidTotal(studentId = null) {
    return db.payments.filter((item) => (!studentId || item.studentId === studentId) && item.status !== 'Paid')
      .reduce((total, item) => total + Number(item.amount || 0), 0);
  }

  function getResults(studentId = null) {
    return db.results.filter((item) => !studentId || item.studentId === studentId);
  }

  function roleTitle(role = session?.role) {
    return ({ admin: 'Department Head', teacher: 'Faculty', student: 'Student' })[role] || 'Guest';
  }

  function pageTitle(key = route) {
    const found = (NAV[session?.role] || []).find((item) => item[0] === key);
    return found?.[1] || 'Overview';
  }

  function renderLogin() {
    app.innerHTML = `
      <main class="login-screen">
        <section class="login-visual" aria-label="CampusOS introduction">
          <div class="brand-lockup"><span class="brand-mark">${icon('mark', 21)}</span><span>CampusOS</span></div>
          <div class="login-hero">
            <div class="login-kicker">One department. One clear view.</div>
            <h1>Run your department with clarity.</h1>
            <p>A shared workspace for department leadership, faculty and students—covering people, programs, classes, resources and academic progress.</p>
            <div class="login-feature-list">
              <div class="login-feature"><span class="feature-dot">${icon('users', 14)}</span>Faculty, staff and student records</div>
              <div class="login-feature"><span class="feature-dot">${icon('calendar', 14)}</span>Programs, courses and timetable</div>
              <div class="login-feature"><span class="feature-dot">${icon('award', 14)}</span>Attendance and academic outcomes</div>
              <div class="login-feature"><span class="feature-dot">${icon('credit', 14)}</span>Budget, labs and announcements</div>
            </div>
          </div>
          <div class="login-visual-footer"><span>CampusOS · Department workspace</span><strong>University Department Management</strong></div>
        </section>
        <section class="login-panel">
          <div class="login-form-wrap">
            <div class="login-mobile-brand brand-lockup"><span class="brand-mark">${icon('mark', 21)}</span><span>CampusOS</span></div>
            <h2>Welcome back</h2>
            <p class="login-intro">Sign in to your department workspace to continue.</p>
            <form data-form="login" autocomplete="on">
              <div class="form-row"><label class="form-label" for="login-email">Email address</label><input class="field" id="login-email" name="email" type="email" autocomplete="username" placeholder="you@campus.edu" required /></div>
              <div class="form-row"><label class="form-label" for="login-password">Password</label><input class="field" id="login-password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required /></div>
              <div class="form-error" role="alert">${escapeHtml(loginError)}</div>
              <button class="login-submit" type="submit">Sign in to CampusOS ${icon('arrow', 15)}</button>
            </form>
            <div class="demo-divider">Try a demo account</div>
            <div class="demo-account-list">
              ${demoButton('admin', 'Dr. Ayesha Rahman', 'Department Head', 'admin@campus.edu', 'AR')}
              ${demoButton('teacher', 'Farhan Ahmed', 'Faculty', 'teacher@campus.edu', 'FA')}
              ${demoButton('student', 'Nabila Khan', 'Student', 'nabila@campus.edu', 'NK')}
            </div>
            <p class="demo-footnote">Demo credentials are for this classroom prototype only. Data you change stays in this browser.</p>
            <button class="login-bottom-link" type="button" data-action="reset-demo">Reset sample data</button>
          </div>
        </section>
      </main>`;
  }

  function demoButton(role, name, label, email, avatar) {
    return `<button class="demo-account" type="button" data-demo-login="${role}"><span class="demo-account-copy"><span class="role-avatar ${role}">${avatar}</span><span><span class="demo-account-name">${escapeHtml(name)} <span style="color:#9aa3b2;font-weight:500">· ${label}</span></span><span class="demo-account-email">${email}</span></span></span><span class="demo-account-arrow">${icon('chevron', 15)}</span></button>`;
  }

  function renderShell() {
    const nav = NAV[session.role] || NAV.student;
    const initialsValue = initials(session.name);
    const avatarRole = session.role;
    app.innerHTML = `
      <div class="app-shell">
        <div class="sidebar-scrim" data-action="close-sidebar"></div>
        <aside class="sidebar" aria-label="Main navigation">
          <div class="brand-lockup"><span class="brand-mark">${icon('mark', 20)}</span><span>CampusOS</span></div>
          <div class="brand-caption">Department workspace</div>
          <div class="nav-label">Workspace</div>
          <nav class="side-nav">
            ${nav.map(([key, label, iconName]) => `<button type="button" class="${route === key ? 'active' : ''}" data-route="${key}">${icon(iconName, 16)}<span>${label}</span>${key === 'students' && session.role === 'admin' ? `<span class="nav-count">${db.students.length}</span>` : ''}</button>`).join('')}
          </nav>
          <div class="sidebar-spacer"></div>
          <div class="sidebar-note"><div class="sidebar-note-title">${icon('help', 15)} Department office</div><p>${escapeHtml(db.department.shortName)} operations, people and academic services in one place.</p></div>
          ${session.role === 'admin' ? `<button class="sidebar-reset" type="button" data-action="reset-demo">Reset sample data</button>` : ''}
          <div class="sidebar-user"><span class="avatar ${avatarRole}">${initialsValue}</span><span><span class="sidebar-user-name">${escapeHtml(session.name)}</span><span class="sidebar-user-role">${roleTitle()}</span></span></div>
        </aside>
        <main class="main-shell">
          <header class="topbar">
            <div class="topbar-left">
              <button class="icon-button menu-toggle" type="button" data-action="toggle-sidebar" aria-label="Open navigation">${icon('grid', 16)}</button>
              <div><div class="topbar-eyebrow">${escapeHtml(db.department.shortName)} department</div><div class="topbar-title">${escapeHtml(pageTitle())}</div></div>
            </div>
            <div class="topbar-right">
              <label class="global-search" aria-label="Search current page">${icon('search', 14)}<input type="search" placeholder="Search this view..." data-search-table /></label>
              <button class="icon-button" type="button" aria-label="Notifications" title="Notifications are not connected in this demo">${icon('bell', 16)}<span class="notification-dot"></span></button>
              <div class="profile-top"><span class="avatar ${avatarRole}">${initialsValue}</span><span class="profile-copy"><span class="profile-name">${escapeHtml(session.name)}</span><span class="profile-role">${roleTitle()}</span></span><button class="signout-button" type="button" data-action="signout">Sign out</button></div>
            </div>
          </header>
          <section id="page-content" class="page-content">${pageBody()}</section>
        </main>
      </div>
      <div id="modal-root" class="modal-root"></div>`;
  }

  function render() {
    if (!session) {
      renderLogin();
      return;
    }
    const allowed = NAV[session.role].map((item) => item[0]);
    if (!allowed.includes(route)) route = 'dashboard';
    renderShell();
  }

  function refreshPage() {
    const content = app.querySelector('#page-content');
    if (content) content.innerHTML = pageBody();
    const title = app.querySelector('.topbar-title');
    if (title) title.textContent = pageTitle();
  }

  function pageBody() {
    switch (route) {
      case 'department': return renderDepartmentPage();
      case 'faculty': return renderFacultyPage();
      case 'students': return renderStudentsPage();
      case 'programs': return renderProgramsPage();
      case 'courses': return renderCoursesPage();
      case 'timetable': return renderTimetablePage();
      case 'attendance': return renderAttendancePage();
      case 'results': return renderResultsPage();
      case 'budget': return renderBudgetPage();
      case 'notices': return renderNoticesPage();
      case 'payments': return renderPaymentsPage();
      case 'records': return renderRecordsPage();
      default: return renderDashboard();
    }
  }

  function pageHeader(title, subtitle, action = '') {
    return `<div class="page-heading"><div><h2>${title}</h2><p>${subtitle}</p></div><div class="heading-actions">${action}</div></div>`;
  }

  function actionButton(label, action, style = 'btn-primary', iconName = 'plus') {
    return `<button type="button" class="btn ${style}" data-action="${action}">${icon(iconName, 14)}${label}</button>`;
  }

  function metricCard(label, value, note, iconName, color, trend = '') {
    return `<article class="metric-card"><div class="metric-top"><span class="metric-icon ${color}">${icon(iconName, 17)}</span>${trend ? `<span class="badge ${trend.className || 'active'}">${trend.text}</span>` : ''}</div><div class="metric-label">${label}</div><div class="metric-value">${value}</div><div class="metric-foot">${note}</div></article>`;
  }

  function greeting() {
    const hour = new Date().getHours();
    return hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
  }

  function renderDashboard() {
    const dateText = new Date().toLocaleDateString('en-BD', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
    const firstName = session.name.split(' ')[0];
    const welcome = `<section class="welcome-banner"><div class="welcome-copy"><div class="welcome-date">${escapeHtml(dateText)}</div><h2>${greeting()}, ${escapeHtml(firstName)}.</h2><p>${dashboardSubline()}</p></div><div class="welcome-art">${icon('cap', 34)}</div></section>`;
    if (session.role === 'admin') return welcome + adminDashboard();
    if (session.role === 'teacher') return welcome + teacherDashboard();
    return welcome + studentDashboard();
  }

  function dashboardSubline() {
    if (session.role === 'admin') return 'Your department’s people, programs and resources at a glance.';
    if (session.role === 'teacher') return 'Your department classes, academic work and colleagues in one view.';
    return 'Your courses, academic progress and department updates in one view.';
  }

  function adminDashboard() {
    const activeStudents = db.students.filter((student) => student.status === 'Active').length;
    const activeFaculty = db.faculty.filter((person) => person.status === 'Active').length;
    const allocated = db.budget.reduce((sum, item) => sum + Number(item.allocated || 0), 0);
    const spent = db.budget.reduce((sum, item) => sum + Number(item.spent || 0), 0);
    const budgetRate = allocated ? Math.round((spent / allocated) * 100) : 0;
    const weekly = Array.from({ length: 7 }, (_, i) => {
      const date = offsetDate(i - 6);
      const records = db.attendance.filter((item) => item.date === date);
      const value = records.length ? Math.round((records.filter((item) => item.status !== 'absent').length / records.length) * 100) : 0;
      return { date, value, label: new Date(`${date}T00:00:00`).toLocaleDateString('en-BD', { weekday: 'short' }) };
    });
    const programStats = db.programs.map((program) => ({
      name: program.name.replace('Computer Science & Engineering', 'CSE').replace('Postgraduate Diploma in ', ''),
      count: db.students.filter((student) => student.program === program.name).length
    }));
    const maxProgram = Math.max(1, ...programStats.map((item) => item.count));
    const todayName = new Date().toLocaleDateString('en-US', { weekday: 'long' });
    const todayClasses = db.timetable.filter((item) => item.day === todayName).sort((a, b) => a.start.localeCompare(b.start));
    const publishedNotices = db.notices.filter((item) => item.status === 'Published').slice().sort((a, b) => a.date.localeCompare(b.date)).slice(0, 3);
    return `
      <div class="metric-grid">
        ${metricCard('Active students', activeStudents, `${db.students.length} profiles in this department`, 'users', 'purple')}
        ${metricCard('Faculty & staff', activeFaculty, 'Department team members', 'users', 'teal')}
        ${metricCard('Academic programs', db.programs.filter((item) => item.status === 'Active').length, `${db.programs.length} active and planned`, 'cap', 'orange')}
        ${metricCard('Budget utilization', `${budgetRate}%`, `${money(spent)} of ${money(allocated)} allocated`, 'chart', 'blue')}
      </div>
      <div class="dashboard-grid">
        <section class="card"><div class="card-heading"><div><h3>Department attendance</h3><p>Class attendance across the last seven days</p></div><div class="chart-legend"><span class="legend-dot"></span>Attendance rate</div></div><div class="bar-chart">${weekly.map((item) => `<div class="bar-col"><span class="bar-value">${item.value}%</span><div class="bar-track" title="${formatDate(item.date)} · ${item.value}%"><div class="bar-fill" style="height:${Math.max(5, item.value)}%"></div></div><span class="bar-label">${item.label}</span></div>`).join('')}</div></section>
        <section class="card"><div class="card-heading"><div><h3>Program enrollment</h3><p>Students by degree program</p></div><span class="metric-icon purple">${icon('chart', 16)}</span></div><div class="program-list">${programStats.map((item) => `<div class="program-row"><span class="program-name">${escapeHtml(item.name)}</span><div class="program-track"><div class="program-fill" style="width:${Math.round(item.count / maxProgram * 100)}%"></div></div><span class="program-count">${item.count}</span></div>`).join('')}</div></section>
      </div>
      <div class="dashboard-grid equal">
        <section class="card"><div class="card-heading"><div><h3>Department shortcuts</h3><p>Common coordination tasks</p></div></div><div class="quick-actions">
          <button type="button" class="quick-action" data-action="add-faculty"><span class="quick-action-icon">${icon('users', 14)}</span>Add faculty or staff</button>
          <button type="button" class="quick-action" data-action="add-program"><span class="quick-action-icon">${icon('cap', 14)}</span>Create a program</button>
          <button type="button" class="quick-action" data-action="add-course"><span class="quick-action-icon">${icon('book', 14)}</span>Set up a course</button>
          <button type="button" class="quick-action" data-route="timetable"><span class="quick-action-icon">${icon('calendar', 14)}</span>Manage timetable</button>
        </div></section>
        <section class="card"><div class="card-heading"><div><h3>Today’s teaching schedule</h3><p>${escapeHtml(todayName)} · rooms and instructors</p></div><button type="button" class="card-more" data-route="timetable">Full timetable</button></div><div class="course-mini-list">${todayClasses.length ? todayClasses.map((item) => {
          const course = courseByCode(item.courseCode);
          return `<div class="course-mini"><span class="course-code-chip">${escapeHtml(item.start)}</span><div class="course-mini-main"><strong>${escapeHtml(course?.title || item.courseCode)}</strong><span>${escapeHtml(item.courseCode)} · ${escapeHtml(item.room)}</span></div><span class="course-mini-meta">${escapeHtml(item.teacher)}</span></div>`;
        }).join('') : '<div class="empty-state">No classes scheduled for today.</div>'}</div></section>
      </div>
      <div class="dashboard-grid equal">
        <section class="card"><div class="card-heading"><div><h3>Department notices</h3><p>Published reminders and upcoming events</p></div><button type="button" class="card-more" data-route="notices">View all</button></div><div class="notice-mini-list">${publishedNotices.map((notice) => `<div class="notice-mini"><span class="notice-date-chip"><strong>${new Date(`${notice.date}T00:00:00`).getDate()}</strong><small>${new Date(`${notice.date}T00:00:00`).toLocaleDateString('en-BD', { month: 'short' })}</small></span><div><strong>${escapeHtml(notice.title)}</strong><span>${escapeHtml(notice.category)} · ${formatDate(notice.date)}</span></div></div>`).join('') || '<div class="empty-state">No notices published.</div>'}</div></section>
        <section class="card"><div class="card-heading"><div><h3>Resource & budget pulse</h3><p>Approved allocation used so far this year</p></div><button type="button" class="card-more" data-route="budget">Open ledger</button></div><div class="budget-pulse"><div class="budget-pulse-top"><span>${money(spent)} used</span><strong>${money(Math.max(allocated - spent, 0))} remaining</strong></div><div class="budget-meter"><div style="width:${Math.min(100, budgetRate)}%"></div></div><div class="budget-pulse-foot"><span>${budgetRate}% utilized</span><span>${db.resources.length} tracked resource types</span></div></div><div class="quick-action" style="margin-top:14px;cursor:pointer" data-route="budget"><span class="quick-action-icon">${icon('credit', 14)}</span>Review requests and equipment</div></section>
      </div>`;
  }

  function teacherDashboard() {
    const courses = coursesForUser();
    const courseCodes = courses.map((course) => course.code);
    const roster = new Set(courses.flatMap((course) => course.studentIds || []));
    const todayMarks = db.attendance.filter((item) => item.date === today && courseCodes.includes(item.courseCode));
    const results = db.results.filter((item) => courseCodes.includes(item.courseCode));
    return `
      <div class="metric-grid">
        ${metricCard('My courses', courses.length, 'Assigned this term', 'book', 'purple')}
        ${metricCard('Students in my classes', roster.size, 'Across your course rosters', 'users', 'teal')}
        ${metricCard('Attendance today', todayMarks.length, 'Marks in your courses', 'calendar', 'orange')}
        ${metricCard('Results recorded', results.length, 'Across assigned courses', 'award', 'blue')}
      </div>
      <div class="dashboard-grid equal">
        <section class="card"><div class="card-heading"><div><h3>Your teaching schedule</h3><p>Assigned courses and upcoming class times</p></div><button type="button" class="card-more" data-route="courses">All courses</button></div><div class="course-mini-list">${courses.length ? courses.map((course) => `<div class="course-mini"><span class="course-code-chip">${escapeHtml(course.code.split('-')[0])}</span><div class="course-mini-main"><strong>${escapeHtml(course.title)}</strong><span>${escapeHtml(course.code)} · ${escapeHtml(course.schedule)}</span></div><span class="course-mini-meta">${(course.studentIds || []).length} students</span></div>`).join('') : '<div class="empty-state">No courses assigned to this teacher account.</div>'}</div></section>
        <section class="card"><div class="card-heading"><div><h3>Teaching shortcuts</h3><p>Keep your class records current</p></div></div><div class="quick-actions">
          <button type="button" class="quick-action" data-route="attendance"><span class="quick-action-icon">${icon('calendar', 14)}</span>Record attendance</button>
          <button type="button" class="quick-action" data-action="add-result"><span class="quick-action-icon">${icon('award', 14)}</span>Enter a result</button>
          <button type="button" class="quick-action" data-route="students"><span class="quick-action-icon">${icon('users', 14)}</span>View class roster</button>
          <button type="button" class="quick-action" data-route="courses"><span class="quick-action-icon">${icon('book', 14)}</span>Review course details</button>
        </div></section>
      </div>
      <div class="dashboard-grid equal"><section class="card"><div class="card-heading"><div><h3>Attendance reminder</h3><p>Records are saved in this browser for the prototype</p></div><span class="metric-icon orange">${icon('clock', 16)}</span></div><p style="color:#7d879a;font-size:10px;line-height:1.7;margin:0">Choose a course and date in Attendance, mark each student, and save the register. Use the same course roster when entering results.</p></section><section class="card"><div class="card-heading"><div><h3>Results at a glance</h3><p>Latest grade entries</p></div><button type="button" class="card-more" data-route="results">Open results</button></div>${latestResultsHTML(results.slice(-4).reverse())}</section></div>`;
  }

  function studentDashboard() {
    const student = activeStudent();
    const courses = coursesForUser();
    const myPayments = db.payments.filter((payment) => payment.studentId === student.id && payment.status !== 'Paid');
    const nextPayment = [...myPayments].sort((a, b) => String(a.dueDate).localeCompare(String(b.dueDate)))[0];
    const myResults = getResults(student.id);
    const gpa = student.gpa ?? (myResults.length ? (myResults.reduce((sum, item) => sum + gradePoints(item.grade), 0) / myResults.length).toFixed(2) : '—');
    return `
      <div class="metric-grid">
        ${metricCard('Current GPA', Number(gpa).toFixed(2), `${myResults.length} results recorded`, 'award', 'purple')}
        ${metricCard('Attendance rate', `${attendanceRate(student.id)}%`, 'Across recorded classes', 'calendar', 'teal')}
        ${metricCard('Enrolled courses', courses.length, `Semester ${student.semester}`, 'book', 'orange')}
        ${metricCard('Outstanding fees', money(unpaidTotal(student.id)), 'Pending and overdue', 'credit', 'red')}
      </div>
      <div class="dashboard-grid equal">
        <section class="card"><div class="card-heading"><div><h3>Your courses</h3><p>Courses you are enrolled in this term</p></div><button type="button" class="card-more" data-route="courses">View all</button></div><div class="course-mini-list">${courses.slice(0, 4).map((course) => `<div class="course-mini"><span class="course-code-chip">${escapeHtml(course.code.split('-')[0])}</span><div class="course-mini-main"><strong>${escapeHtml(course.title)}</strong><span>${escapeHtml(course.code)} · ${escapeHtml(course.schedule)}</span></div><span class="course-mini-meta">${course.credits} credits</span></div>`).join('') || '<div class="empty-state">No enrolled courses yet.</div>'}</div></section>
        <section class="card"><div class="card-heading"><div><h3>Fee reminder</h3><p>Your next outstanding payment</p></div><span class="metric-icon orange">${icon('receipt', 16)}</span></div>${nextPayment ? `<div class="payment-highlight"><div><strong>${money(nextPayment.amount)}</strong><span>${escapeHtml(nextPayment.description)} · Due ${formatDate(nextPayment.dueDate)}</span></div><button type="button" class="btn btn-secondary" data-route="payments">Review</button></div>` : '<div class="empty-state">You are all caught up—no outstanding fees.</div>'}<div class="record-section"><h4 class="record-section-title">Recent results</h4>${latestResultsHTML(myResults.slice(-3).reverse())}</div></section>
      </div>
      <div class="dashboard-grid equal"><section class="card"><div class="card-heading"><div><h3>Academic snapshot</h3><p>Your personal record at a glance</p></div><button type="button" class="card-more" data-route="records">Open records</button></div><div class="record-stat-grid"><div class="record-stat"><div class="record-stat-label">Student ID</div><div class="record-stat-value" style="font-size:14px">${escapeHtml(student.id)}</div><div class="record-stat-note">Official campus record</div></div><div class="record-stat"><div class="record-stat-label">Semester</div><div class="record-stat-value">${student.semester}</div><div class="record-stat-note">Current study period</div></div><div class="record-stat"><div class="record-stat-label">Status</div><div class="record-stat-value" style="font-size:14px"><span class="badge ${student.status.toLowerCase()}">${student.status}</span></div><div class="record-stat-note">Enrollment standing</div></div></div></section><section class="card"><div class="card-heading"><div><h3>Quick links</h3><p>Jump to your student services</p></div></div><div class="quick-actions"><button type="button" class="quick-action" data-route="attendance"><span class="quick-action-icon">${icon('calendar', 14)}</span>Attendance history</button><button type="button" class="quick-action" data-route="results"><span class="quick-action-icon">${icon('award', 14)}</span>View results</button><button type="button" class="quick-action" data-route="payments"><span class="quick-action-icon">${icon('credit', 14)}</span>Fee payments</button><button type="button" class="quick-action" data-route="records"><span class="quick-action-icon">${icon('folder', 14)}</span>Academic record</button></div></section></div>`;
  }

  function latestResultsHTML(items) {
    if (!items.length) return '<div class="empty-state">No results available yet.</div>';
    return `<div class="course-mini-list">${items.map((result) => {
      const course = courseByCode(result.courseCode);
      return `<div class="course-mini"><span class="grade-mark">${escapeHtml(result.grade)}</span><div class="course-mini-main"><strong>${escapeHtml(course?.title || result.courseCode)}</strong><span>${escapeHtml(result.courseCode)} · ${escapeHtml(result.term)}</span></div><span class="course-mini-meta">${Number(result.score)}%</span></div>`;
    }).join('')}</div>`;
  }

  function studentCell(student, index = 0) {
    return `<div class="student-cell"><span class="avatar alt-${index % 4}">${initials(student.name)}</span><span><span class="table-primary">${escapeHtml(student.name)}</span><span class="table-secondary">${escapeHtml(student.id)}</span></span></div>`;
  }

  function tableSearch(placeholder = 'Search records...') {
    return `<label class="table-search">${icon('search', 13)}<input type="search" data-search-table placeholder="${placeholder}" aria-label="${placeholder}" /></label>`;
  }

  function statusBadge(status) {
    const cls = String(status || 'neutral').toLowerCase().replace(/\s+/g, '-');
    return `<span class="badge ${escapeHtml(cls)}">${escapeHtml(status || '—')}</span>`;
  }

  function rowAction(action, id, title, iconName, danger = false) {
    return `<button class="row-action ${danger ? 'danger' : ''}" type="button" data-action="${action}" data-id="${escapeHtml(id)}" aria-label="${title}" title="${title}">${icon(iconName, 14)}</button>`;
  }

  function renderDepartmentPage() {
    const department = db.department;
    const students = db.students.filter((student) => student.status === 'Active').length;
    const facultyCount = db.faculty.filter((person) => person.type === 'Faculty' && person.status === 'Active').length;
    const staffCount = db.faculty.filter((person) => person.type === 'Staff' && person.status === 'Active').length;
    const isAdmin = session.role === 'admin';
    return `${pageHeader('Department profile', 'Department identity, leadership and service information.', isAdmin ? actionButton('Edit department', 'edit-department', 'btn-primary', 'edit') : '')}
      <section class="department-hero"><div class="department-hero-mark">${icon('cap', 30)}</div><div class="department-hero-copy"><span>${escapeHtml(department.shortName)} · ${escapeHtml(department.campus)}</span><h3>${escapeHtml(department.name)}</h3><p>${escapeHtml(department.vision)}</p></div><div class="department-hero-side"><strong>${students}</strong><span>active students</span></div></section>
      <div class="metric-grid">${metricCard('Faculty members', facultyCount, 'Academic teaching team', 'users', 'purple')}${metricCard('Department staff', staffCount, 'Academic and lab support', 'users', 'teal')}${metricCard('Programs', db.programs.length, 'Degree and diploma pathways', 'cap', 'orange')}${metricCard('Courses', db.courses.length, 'Current department catalog', 'book', 'blue')}</div>
      <div class="department-detail-grid"><section class="card"><div class="card-heading"><div><h3>Office information</h3><p>Contact and location details</p></div><span class="metric-icon purple">${icon('pin', 16)}</span></div><div class="department-info-list"><div><span>Department head</span><strong>${escapeHtml(department.head)}</strong></div><div><span>Campus</span><strong>${escapeHtml(department.campus)}</strong></div><div><span>Office location</span><strong>${escapeHtml(department.building)} · ${escapeHtml(department.office)}</strong></div><div><span>Email</span><strong>${escapeHtml(department.email)}</strong></div><div><span>Phone</span><strong>${escapeHtml(department.phone)}</strong></div></div></section>
      <section class="card"><div class="card-heading"><div><h3>Academic programs</h3><p>Current offerings managed by the department</p></div><button type="button" class="card-more" data-route="programs">Open programs</button></div><div class="course-mini-list">${db.programs.map((program) => `<div class="course-mini"><span class="course-code-chip">${escapeHtml(program.level.slice(0, 3).toUpperCase())}</span><div class="course-mini-main"><strong>${escapeHtml(program.name)}</strong><span>${escapeHtml(program.duration)} · ${program.credits} credits</span></div><span class="course-mini-meta">${db.students.filter((student) => student.program === program.name).length} students</span></div>`).join('')}</div></section></div>
      <div class="department-detail-grid"><section class="card"><div class="card-heading"><div><h3>Department leadership</h3><p>Key academic and operational contacts</p></div><button type="button" class="card-more" data-route="faculty">Faculty directory</button></div><div class="course-mini-list">${db.faculty.slice(0, 4).map((person) => `<div class="course-mini"><span class="avatar">${initials(person.name)}</span><div class="course-mini-main"><strong>${escapeHtml(person.name)}</strong><span>${escapeHtml(person.title)} · ${escapeHtml(person.office)}</span></div><span class="badge ${person.type === 'Staff' ? 'neutral' : 'active'}">${escapeHtml(person.type)}</span></div>`).join('')}</div></section>
      <section class="card"><div class="card-heading"><div><h3>Department priorities</h3><p>Operational areas in this workspace</p></div></div><div class="priority-list"><div><span class="priority-number">01</span><span><strong>Academic delivery</strong><small>Programs, course plans and class scheduling</small></span></div><div><span class="priority-number">02</span><span><strong>People & student support</strong><small>Faculty, staff, student records and outcomes</small></span></div><div><span class="priority-number">03</span><span><strong>Resources & communication</strong><small>Budget oversight, equipment and notices</small></span></div></div></section></div>`;
  }

  function renderFacultyPage() {
    const isAdmin = session.role === 'admin';
    const people = db.faculty.slice().sort((a, b) => a.type.localeCompare(b.type) || a.name.localeCompare(b.name));
    return `${pageHeader(isAdmin ? 'Faculty & staff' : 'Faculty directory', isAdmin ? 'Manage department faculty members and operational staff.' : 'Find academic and support contacts in your department.', isAdmin ? actionButton('Add team member', 'add-faculty') : '')}
      <div class="metric-grid">${metricCard('Faculty', people.filter((person) => person.type === 'Faculty').length, 'Teaching and research staff', 'users', 'purple')}${metricCard('Department staff', people.filter((person) => person.type === 'Staff').length, 'Administrative and lab support', 'users', 'teal')}${metricCard('Active team', people.filter((person) => person.status === 'Active').length, 'Current department directory', 'check', 'orange')}${metricCard('Courses assigned', db.courses.length, 'Across the department', 'book', 'blue')}</div>
      <section class="card table-card"><div class="table-toolbar"><div><div class="table-toolbar-title">Department directory</div><div class="table-toolbar-sub">${people.length} people · ${people.filter((person) => person.type === 'Faculty').length} faculty and ${people.filter((person) => person.type === 'Staff').length} staff</div></div><div class="table-tool-right">${tableSearch('Search by name, title, office...')}</div></div><div class="table-scroll"><table><thead><tr><th>Name</th><th>Position</th><th>Type</th><th>Email</th><th>Office</th><th>Status</th>${isAdmin ? '<th>Actions</th>' : ''}</tr></thead><tbody>${people.map((person, index) => `<tr class="searchable-row"><td><div class="student-cell"><span class="avatar alt-${index % 4}">${initials(person.name)}</span><span><span class="table-primary">${escapeHtml(person.name)}</span><span class="table-secondary">${escapeHtml(person.id)}</span></span></div></td><td>${escapeHtml(person.title)}</td><td>${statusBadge(person.type)}</td><td>${escapeHtml(person.email)}</td><td>${escapeHtml(person.office)}</td><td>${statusBadge(person.status)}</td>${isAdmin ? `<td><div class="action-group">${rowAction('edit-faculty', person.id, 'Edit directory entry', 'edit')}${rowAction('delete-faculty', person.id, 'Delete directory entry', 'trash', true)}</div></td>` : ''}</tr>`).join('') || `<tr><td colspan="7" class="empty-state">No department team members found.</td></tr>`}</tbody></table></div></section>`;
  }

  function renderProgramsPage() {
    const isAdmin = session.role === 'admin';
    const programs = db.programs;
    return `${pageHeader('Academic programs', 'Manage the department’s degree pathways, duration and coordinators.', isAdmin ? actionButton('Add program', 'add-program') : '')}
      <div class="program-management-grid">${programs.map((program) => {
        const count = db.students.filter((student) => student.program === program.name).length;
        return `<article class="program-management-card searchable-row"><div class="program-card-head"><span class="program-icon">${icon('cap', 18)}</span><span class="program-level">${escapeHtml(program.level)}</span></div><h3>${escapeHtml(program.name)}</h3><p>Program coordinator: <strong>${escapeHtml(program.coordinator)}</strong></p><div class="program-card-stats"><div><strong>${count}</strong><span>students</span></div><div><strong>${escapeHtml(program.duration)}</strong><span>duration</span></div><div><strong>${program.credits}</strong><span>credits</span></div></div><div class="program-card-foot">${statusBadge(program.status)}${isAdmin ? `<span class="action-group">${rowAction('edit-program', program.id, 'Edit program', 'edit')}${rowAction('delete-program', program.id, 'Delete program', 'trash', true)}</span>` : ''}</div></article>`;
      }).join('') || '<section class="card empty-state">No programs have been configured.</section>'}</div>`;
  }

  function renderTimetablePage() {
    const isAdmin = session.role === 'admin';
    let entries = db.timetable.slice();
    if (session.role === 'teacher') entries = entries.filter((item) => item.teacher === session.name);
    if (session.role === 'student') entries = entries.filter((item) => coursesForUser().some((course) => course.code === item.courseCode));
    const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    entries.sort((a, b) => days.indexOf(a.day) - days.indexOf(b.day) || a.start.localeCompare(b.start));
    return `${pageHeader(session.role === 'student' ? 'My timetable' : 'Department timetable', 'Weekly class schedule, room assignments and instructor coverage.', isAdmin ? actionButton('Add class slot', 'add-timetable', 'btn-primary', 'plus') : '')}
      <div class="timetable-summary">${days.slice(0, 5).map((day) => `<div class="timetable-day"><span>${day.slice(0, 3)}</span><strong>${entries.filter((item) => item.day === day).length}</strong><small>class slots</small></div>`).join('')}</div>
      <section class="card table-card"><div class="table-toolbar"><div><div class="table-toolbar-title">Weekly class schedule</div><div class="table-toolbar-sub">${entries.length} scheduled course sessions · Savar Campus</div></div><div class="table-tool-right">${tableSearch('Search course, room, instructor...')}</div></div><div class="table-scroll"><table><thead><tr><th>Day & time</th><th>Course</th><th>Instructor</th><th>Room / lab</th><th>Enrolled</th>${isAdmin ? '<th>Actions</th>' : ''}</tr></thead><tbody>${entries.map((item) => {
        const course = courseByCode(item.courseCode) || { title: item.courseCode, studentIds: [] };
        return `<tr class="searchable-row"><td><span class="table-primary">${escapeHtml(item.day)}</span><span class="table-secondary">${formatTime(item.start)}–${formatTime(item.end)}</span></td><td><span class="table-primary">${escapeHtml(course.title)}</span><span class="table-secondary">${escapeHtml(item.courseCode)}</span></td><td>${escapeHtml(item.teacher)}</td><td>${escapeHtml(item.room)}</td><td>${(course.studentIds || []).length}</td>${isAdmin ? `<td><div class="action-group">${rowAction('edit-timetable', item.id, 'Edit class slot', 'edit')}${rowAction('delete-timetable', item.id, 'Delete class slot', 'trash', true)}</div></td>` : ''}</tr>`;
      }).join('') || `<tr><td colspan="6" class="empty-state">No class sessions match this timetable.</td></tr>`}</tbody></table></div></section>`;
  }

  function renderBudgetPage() {
    const totalAllocated = db.budget.reduce((sum, item) => sum + Number(item.allocated || 0), 0);
    const totalSpent = db.budget.reduce((sum, item) => sum + Number(item.spent || 0), 0);
    const pending = db.budget.filter((item) => item.status === 'Pending approval').length;
    const actions = `${actionButton('Add allocation', 'add-budget', 'btn-secondary', 'plus')}${actionButton('Add resource', 'add-resource', 'btn-primary', 'plus')}`;
    return `${pageHeader('Budget & resources', 'Oversee annual allocations, spending requests, laboratories and department equipment.', actions)}
      <div class="metric-grid">${metricCard('Annual allocation', money(totalAllocated), `${db.budget.length} budget lines`, 'credit', 'purple')}${metricCard('Spent to date', money(totalSpent), `${totalAllocated ? Math.round(totalSpent / totalAllocated * 100) : 0}% of allocation`, 'chart', 'teal')}${metricCard('Balance remaining', money(Math.max(totalAllocated - totalSpent, 0)), 'Across tracked budget lines', 'receipt', 'orange')}${metricCard('Pending approvals', pending, 'Requests awaiting department review', 'clock', 'red')}</div>
      <section class="card table-card"><div class="table-toolbar"><div><div class="table-toolbar-title">Department budget ledger</div><div class="table-toolbar-sub">FY 2026 · Values in Bangladeshi taka</div></div><div class="table-tool-right">${tableSearch('Search category or allocation...')}</div></div><div class="table-scroll"><table><thead><tr><th>Category</th><th>Description</th><th>Period</th><th>Allocated</th><th>Spent</th><th>Progress</th><th>Status</th><th>Actions</th></tr></thead><tbody>${db.budget.map((item) => {
        const pct = item.allocated ? Math.min(100, Math.round(item.spent / item.allocated * 100)) : 0;
        return `<tr class="searchable-row"><td><span class="table-primary">${escapeHtml(item.category)}</span></td><td>${escapeHtml(item.description)}</td><td>${escapeHtml(item.period)}</td><td>${money(item.allocated)}</td><td>${money(item.spent)}</td><td><div class="budget-row-progress"><span>${pct}%</span><div class="budget-meter"><div style="width:${pct}%"></div></div></div></td><td>${statusBadge(item.status)}</td><td><div class="action-group">${item.status === 'Pending approval' ? `<button type="button" class="btn btn-quiet" data-action="approve-budget" data-id="${escapeHtml(item.id)}">Approve</button>` : ''}${rowAction('edit-budget', item.id, 'Edit budget line', 'edit')}${rowAction('delete-budget', item.id, 'Delete budget line', 'trash', true)}</div></td></tr>`;
      }).join('') || '<tr><td colspan="8" class="empty-state">No budget lines.</td></tr>'}</tbody></table></div></section>
      <div class="record-section"><div class="page-heading" style="margin-bottom:12px"><div><h3 style="margin:0;font-size:14px">Department asset register</h3><p>Inventory of shared labs, teaching and research resources.</p></div></div><section class="card table-card"><div class="table-toolbar"><div><div class="table-toolbar-title">Tracked equipment</div><div class="table-toolbar-sub">${db.resources.length} asset categories</div></div><div class="table-tool-right">${tableSearch('Search equipment or room...')}</div></div><div class="table-scroll"><table><thead><tr><th>Resource</th><th>Category</th><th>Location</th><th>Quantity</th><th>Condition</th><th>Actions</th></tr></thead><tbody>${db.resources.map((item) => `<tr class="searchable-row"><td><span class="table-primary">${escapeHtml(item.name)}</span><span class="table-secondary">${escapeHtml(item.id)}</span></td><td>${escapeHtml(item.category)}</td><td>${escapeHtml(item.location)}</td><td>${item.quantity}</td><td>${statusBadge(item.condition === 'Good' ? 'Active' : item.condition)}</td><td><div class="action-group">${rowAction('edit-resource', item.id, 'Edit resource', 'edit')}${rowAction('delete-resource', item.id, 'Delete resource', 'trash', true)}</div></td></tr>`).join('') || '<tr><td colspan="6" class="empty-state">No assets registered.</td></tr>'}</tbody></table></div></section></div>`;
  }

  function renderNoticesPage() {
    const isAdmin = session.role === 'admin';
    const notices = db.notices.filter((item) => isAdmin || item.status === 'Published').slice().sort((a, b) => b.date.localeCompare(a.date));
    return `${pageHeader('Notices & events', 'Department announcements, academic reminders and upcoming activities.', isAdmin ? actionButton('Publish notice', 'add-notice', 'btn-primary', 'plus') : '')}
      <div class="notice-board">${notices.map((notice) => `<article class="notice-card searchable-row"><div class="notice-card-top"><span class="notice-category ${escapeHtml(notice.category.toLowerCase())}">${escapeHtml(notice.category)}</span><span class="notice-card-date">${formatDate(notice.date)}</span></div><h3>${escapeHtml(notice.title)}</h3><p>${escapeHtml(notice.content)}</p><div class="notice-card-foot"><span>Posted by <strong>${escapeHtml(notice.author)}</strong></span><span>${statusBadge(notice.status)}</span>${isAdmin ? `<span class="action-group">${rowAction('edit-notice', notice.id, 'Edit notice', 'edit')}${rowAction('delete-notice', notice.id, 'Delete notice', 'trash', true)}</span>` : ''}</div></article>`).join('') || '<section class="card empty-state">No notices have been published.</section>'}</div>`;
  }

  function renderStudentsPage() {
    const admin = session.role === 'admin';
    const items = admin ? db.students : db.students.filter((student) => coursesForUser().some((course) => course.studentIds?.includes(student.id)));
    const addAction = admin ? actionButton('Add student', 'add-student') : '';
    return `${pageHeader(admin ? 'Student directory' : 'Class roster', admin ? 'Manage student profiles and enrollment status.' : 'Students enrolled in the courses assigned to you.', addAction)}
      <section class="card table-card"><div class="table-toolbar"><div><div class="table-toolbar-title">${admin ? 'All students' : 'Your students'}</div><div class="table-toolbar-sub">${items.length} student profiles</div></div><div class="table-tool-right">${tableSearch('Search by name, ID, program...')}</div></div>
      <div class="table-scroll"><table><thead><tr><th>Student</th><th>Program</th><th>Semester</th><th>Attendance</th><th>GPA</th><th>Status</th><th>Actions</th></tr></thead><tbody>
      ${items.length ? items.map((student, index) => `<tr class="searchable-row"> <td>${studentCell(student, index)}</td><td>${escapeHtml(student.program)}</td><td>${student.semester}</td><td><span class="table-primary">${attendanceRate(student.id)}%</span></td><td><span class="table-primary">${Number(student.gpa || 0).toFixed(2)}</span></td><td>${statusBadge(student.status)}</td><td><div class="action-group">${rowAction('view-record', student.id, 'View academic record', 'eye')}${admin ? `${rowAction('edit-student', student.id, 'Edit student', 'edit')}${rowAction('delete-student', student.id, 'Delete student', 'trash', true)}` : ''}</div></td></tr>`).join('') : '<tr><td colspan="7" class="empty-state">No students match this view.</td></tr>'}
      </tbody></table></div></section>`;
  }

  function renderCoursesPage() {
    const admin = session.role === 'admin';
    const courses = coursesForUser();
    const addAction = admin ? actionButton('Create course', 'add-course') : '';
    return `${pageHeader(session.role === 'student' ? 'My courses' : 'Course directory', session.role === 'student' ? 'Your current course enrollment and class schedule.' : 'Course catalog, teaching assignments and class rosters.', addAction)}
      ${courses.length ? `<div class="course-grid">${courses.map((course) => `<article class="course-card searchable-row"><div class="course-card-top"><span class="course-card-icon">${icon('book', 17)}</span><span class="course-card-code">${escapeHtml(course.code)}</span></div><h3>${escapeHtml(course.title)}</h3><div class="course-card-dept">${escapeHtml(course.department)} · ${course.credits} credits</div><div class="course-card-meta"><span>${icon('calendar', 12)} ${escapeHtml(course.schedule)}</span><span>${icon('users', 12)} ${(course.studentIds || []).length} students</span></div><div class="course-card-footer"><span class="course-teacher">Instructor: ${escapeHtml(course.teacher)}</span><span class="course-card-actions">${rowAction('view-course', course.code, 'View course roster', 'eye')}${admin ? `${rowAction('edit-course', course.code, 'Edit course', 'edit')}${rowAction('delete-course', course.code, 'Delete course', 'trash', true)}` : ''}</span></div></article>`).join('')}</div>` : '<section class="card empty-state">No courses are assigned to this account.</section>'}`;
  }

  function renderAttendancePage() {
    const studentView = session.role === 'student';
    if (studentView) {
      const student = activeStudent();
      const records = db.attendance.filter((item) => item.studentId === student.id).sort((a, b) => String(b.date).localeCompare(String(a.date)));
      const attended = records.filter((item) => item.status !== 'absent').length;
      return `${pageHeader('Attendance history', 'Review your class attendance and participation record.')}
        <div class="metric-grid">${metricCard('Attendance rate', `${attendanceRate(student.id)}%`, 'Present or late marks', 'calendar', 'teal')}${metricCard('Classes recorded', records.length, 'Across your enrolled courses', 'book', 'purple')}${metricCard('Absences', records.filter((item) => item.status === 'absent').length, 'In recorded sessions', 'clock', 'orange')}${metricCard('Classes attended', attended, 'Present and late combined', 'check', 'blue')}</div>
        ${attendanceHistoryCard(records, true)}`;
    }
    const courses = coursesForUser();
    if (!attendanceCourse || !courses.some((course) => course.code === attendanceCourse)) attendanceCourse = courses[0]?.code || '';
    const course = courseByCode(attendanceCourse);
    const roster = course ? db.students.filter((student) => (course.studentIds || []).includes(student.id)) : [];
    const marks = db.attendance.filter((item) => item.courseCode === attendanceCourse && item.date === attendanceDate);
    const selectedStatus = (studentId) => marks.find((item) => item.studentId === studentId)?.status || '';
    const recent = db.attendance.filter((item) => courses.some((c) => c.code === item.courseCode)).sort((a, b) => String(b.date).localeCompare(String(a.date))).slice(0, 9);
    return `${pageHeader('Attendance tracking', 'Take a class register and review recent attendance records.')}
      <section class="card table-card"><div class="attendance-toolbar"><div class="attendance-filter-group"><label for="attendance-course">Course</label><select id="attendance-course" class="filter-select" data-course-select>${courses.map((item) => `<option value="${escapeHtml(item.code)}" ${item.code === attendanceCourse ? 'selected' : ''}>${escapeHtml(item.code)} · ${escapeHtml(item.title)}</option>`).join('')}</select><label for="attendance-date">Date</label><input id="attendance-date" class="date-field" type="date" value="${escapeHtml(attendanceDate)}" data-attendance-date /></div><div class="attendance-actions"><button class="btn btn-secondary" type="button" data-action="mark-all-present">${icon('check', 13)}Mark all present</button><button class="btn btn-primary" type="button" data-action="save-attendance">${icon('check', 13)}Save register</button></div></div>
      ${course ? `<div class="table-toolbar"><div><div class="table-toolbar-title">${escapeHtml(course.title)} <span style="color:#9099a8;font-weight:500">· ${escapeHtml(course.schedule)}</span></div><div class="table-toolbar-sub">${roster.length} students in this roster · Select a status for each student</div></div><span class="badge neutral">${escapeHtml(course.code)}</span></div><div class="table-scroll"><table><thead><tr><th>Student</th><th>Program</th><th>Attendance status</th></tr></thead><tbody>${roster.map((student, index) => `<tr><td>${studentCell(student, index)}</td><td>${escapeHtml(student.program)}</td><td><select class="mark-select" data-student-mark="${escapeHtml(student.id)}"><option value="" ${!selectedStatus(student.id) ? 'selected' : ''}>Choose status</option><option value="present" ${selectedStatus(student.id) === 'present' ? 'selected' : ''}>Present</option><option value="late" ${selectedStatus(student.id) === 'late' ? 'selected' : ''}>Late</option><option value="absent" ${selectedStatus(student.id) === 'absent' ? 'selected' : ''}>Absent</option></select></td></tr>`).join('') || '<tr><td colspan="3" class="empty-state">No students enrolled in this course.</td></tr>'}</tbody></table></div>` : '<div class="empty-state">No courses are assigned to this account.</div>'}</section>
      <div class="record-section"><h3 class="record-section-title">Recent attendance activity</h3>${attendanceHistoryCard(recent, false)}</div>`;
  }

  function attendanceHistoryCard(records, studentView) {
    return `<section class="card table-card"><div class="table-toolbar"><div><div class="table-toolbar-title">${studentView ? 'Your attendance records' : 'Latest class marks'}</div><div class="table-toolbar-sub">${records.length} records shown</div></div>${!studentView ? tableSearch('Search attendance...') : ''}</div><div class="table-scroll"><table><thead><tr>${studentView ? '<th>Date</th><th>Course</th><th>Instructor</th><th>Status</th>' : '<th>Date</th><th>Student</th><th>Course</th><th>Status</th>'}</tr></thead><tbody>${records.length ? records.map((item, index) => {
      const student = studentById(item.studentId) || { name: 'Deleted student', id: '—' };
      const course = courseByCode(item.courseCode) || { title: item.courseCode, code: item.courseCode, teacher: '—' };
      return `<tr class="${studentView ? '' : 'searchable-row'}">${studentView ? `<td>${formatDate(item.date)}</td><td><span class="table-primary">${escapeHtml(course.title)}</span><span class="table-secondary">${escapeHtml(course.code)}</span></td><td>${escapeHtml(course.teacher)}</td><td>${statusBadge(item.status)}</td>` : `<td>${formatDate(item.date)}</td><td>${studentCell(student, index)}</td><td><span class="table-primary">${escapeHtml(course.code)}</span><span class="table-secondary">${escapeHtml(course.title)}</span></td><td>${statusBadge(item.status)}</td>`}</tr>`;
    }).join('') : `<tr><td colspan="4" class="empty-state">No attendance records found.</td></tr>`}</tbody></table></div></section>`;
  }

  function resultsVisible() {
    if (session.role === 'student') return getResults(activeStudent().id);
    if (session.role === 'teacher') return db.results.filter((result) => coursesForUser().some((course) => course.code === result.courseCode));
    return db.results;
  }

  function renderResultsPage() {
    const canManage = session.role !== 'student';
    const results = resultsVisible().slice().sort((a, b) => String(b.term).localeCompare(String(a.term)) || String(a.courseCode).localeCompare(String(b.courseCode)));
    const action = canManage ? actionButton('Enter result', 'add-result', 'btn-primary', 'plus') : '';
    return `${pageHeader('Result management', session.role === 'student' ? 'Your grades and assessment results.' : 'Record student scores and review academic performance.', action)}
      <section class="card table-card"><div class="table-toolbar"><div><div class="table-toolbar-title">${session.role === 'student' ? 'My results' : 'Assessment results'}</div><div class="table-toolbar-sub">${results.length} result entries</div></div><div class="table-tool-right">${tableSearch('Search by student, course, term...')}</div></div><div class="table-scroll"><table><thead><tr>${session.role === 'student' ? '<th>Course</th><th>Term</th><th>Score</th><th>Grade</th>' : '<th>Student</th><th>Course</th><th>Term</th><th>Score</th><th>Grade</th><th>Actions</th>'}</tr></thead><tbody>${results.length ? results.map((result, index) => {
        const student = studentById(result.studentId) || { name: 'Deleted student', id: '—' };
        const course = courseByCode(result.courseCode) || { code: result.courseCode, title: result.courseCode };
        return `<tr class="searchable-row">${session.role === 'student' ? `<td><span class="table-primary">${escapeHtml(course.title)}</span><span class="table-secondary">${escapeHtml(course.code)}</span></td><td>${escapeHtml(result.term)}</td><td><span class="table-primary">${Number(result.score)}%</span></td><td><span class="grade-mark">${escapeHtml(result.grade)}</span></td>` : `<td>${studentCell(student, index)}</td><td><span class="table-primary">${escapeHtml(course.title)}</span><span class="table-secondary">${escapeHtml(course.code)}</span></td><td>${escapeHtml(result.term)}</td><td>${Number(result.score)}%</td><td><span class="grade-mark">${escapeHtml(result.grade)}</span></td><td><div class="action-group">${rowAction('edit-result', result.id, 'Edit result', 'edit')}${rowAction('delete-result', result.id, 'Delete result', 'trash', true)}</div></td>`}</tr>`;
      }).join('') : `<tr><td colspan="6" class="empty-state">No result entries to show.</td></tr>`}</tbody></table></div></section>
      <p class="modal-note" style="margin:12px 2px 0">Grade bands in this classroom demo: A ≥ 80, A− ≥ 75, B+ ≥ 70, B ≥ 65, B− ≥ 60, C+ ≥ 55, C ≥ 50, D ≥ 45, F &lt; 45.</p>`;
  }

  function renderPaymentsPage() {
    const admin = session.role === 'admin';
    const payments = admin ? db.payments : db.payments.filter((payment) => payment.studentId === activeStudent().id);
    const addAction = admin ? actionButton('Add fee record', 'add-payment', 'btn-primary', 'plus') : '';
    const outstanding = payments.filter((payment) => payment.status !== 'Paid').reduce((sum, payment) => sum + Number(payment.amount || 0), 0);
    return `${pageHeader(admin ? 'Payment management' : 'Fee payments', admin ? 'Track tuition, fees and student payment status.' : 'Review your fee statements and outstanding balances.', addAction)}
      <div class="metric-grid">${metricCard('Total due', money(outstanding), admin ? 'Across all unpaid accounts' : 'Your pending and overdue items', 'credit', 'orange')}${metricCard('Paid records', payments.filter((item) => item.status === 'Paid').length, 'Payment entries marked complete', 'check', 'teal')}${metricCard('Pending records', payments.filter((item) => item.status === 'Pending').length, 'Awaiting payment', 'clock', 'purple')}${metricCard('Overdue records', payments.filter((item) => item.status === 'Overdue').length, 'Past the listed due date', 'receipt', 'red')}</div>
      <section class="card table-card"><div class="table-toolbar"><div><div class="table-toolbar-title">${admin ? 'Fee ledger' : 'My fee statement'}</div><div class="table-toolbar-sub">${payments.length} payment records · Amounts in Bangladeshi taka</div></div><div class="table-tool-right">${tableSearch('Search fee records...')}</div></div><div class="table-scroll"><table><thead><tr>${admin ? '<th>Student</th><th>Fee description</th><th>Due date</th><th>Amount</th><th>Status</th><th>Actions</th>' : '<th>Fee description</th><th>Due date</th><th>Amount</th><th>Status</th><th>Action</th>'}</tr></thead><tbody>${payments.length ? payments.map((payment, index) => {
        const student = studentById(payment.studentId) || { name: 'Deleted student', id: '—' };
        const paid = payment.status === 'Paid';
        return `<tr class="searchable-row">${admin ? `<td>${studentCell(student, index)}</td>` : ''}<td><span class="table-primary">${escapeHtml(payment.description)}</span>${payment.paidDate ? `<span class="table-secondary">Paid ${formatDate(payment.paidDate)}</span>` : ''}</td><td>${formatDate(payment.dueDate)}</td><td><span class="table-primary">${money(payment.amount)}</span></td><td>${statusBadge(payment.status)}</td><td>${admin ? `<div class="action-group">${!paid ? `<button type="button" class="btn btn-quiet" data-action="mark-paid" data-id="${escapeHtml(payment.id)}">Mark paid</button>` : ''}${rowAction('delete-payment', payment.id, 'Delete fee record', 'trash', true)}</div>` : !paid ? `<button type="button" class="btn btn-quiet" data-action="student-pay" data-id="${escapeHtml(payment.id)}">Pay now</button>` : '<span style="color:#8a94a7;font-size:9px">Complete</span>'}</td></tr>`;
      }).join('') : `<tr><td colspan="6" class="empty-state">No fee records found.</td></tr>`}</tbody></table></div></section>
      ${!admin ? '<p class="modal-note" style="margin:12px 2px 0">“Pay now” simulates a payment status update in this demo. No payment gateway or real charge is connected.</p>' : ''}`;
  }

  function renderRecordsPage() {
    if (session.role === 'student') return studentRecordPage(activeStudent());
    const students = session.role === 'admin' ? db.students : db.students.filter((student) => coursesForUser().some((course) => course.studentIds?.includes(student.id)));
    return `${pageHeader('Academic records', 'A consolidated view of student identity, attendance, results and fees.')}
      <section class="card table-card"><div class="table-toolbar"><div><div class="table-toolbar-title">Student academic records</div><div class="table-toolbar-sub">Select a student to view their consolidated record</div></div><div class="table-tool-right">${tableSearch('Search students...')}</div></div><div class="table-scroll"><table><thead><tr><th>Student</th><th>Program</th><th>Semester</th><th>GPA</th><th>Attendance</th><th>Outstanding</th><th>Record</th></tr></thead><tbody>${students.map((student, index) => `<tr class="searchable-row"><td>${studentCell(student, index)}</td><td>${escapeHtml(student.program)}</td><td>${student.semester}</td><td><span class="table-primary">${Number(student.gpa || 0).toFixed(2)}</span></td><td>${attendanceRate(student.id)}%</td><td>${money(unpaidTotal(student.id))}</td><td>${rowAction('view-record', student.id, 'Open academic record', 'eye')}</td></tr>`).join('') || '<tr><td colspan="7" class="empty-state">No student records available.</td></tr>'}</tbody></table></div></section>`;
  }

  function studentRecordPage(student) {
    const courses = db.courses.filter((course) => course.studentIds?.includes(student.id));
    const results = getResults(student.id).slice().sort((a, b) => String(b.term).localeCompare(String(a.term)));
    const payments = db.payments.filter((payment) => payment.studentId === student.id);
    return `${pageHeader('My academic record', 'Your verified campus profile and academic history.')}
      <div class="profile-record-grid"><section class="identity-card"><div class="identity-head"><span class="identity-avatar">${initials(student.name)}</span><div><h3>${escapeHtml(student.name)}</h3><p>${escapeHtml(student.program)}</p></div></div><div class="identity-details"><div class="identity-detail"><span>Student ID</span><strong>${escapeHtml(student.id)}</strong></div><div class="identity-detail"><span>Email</span><strong>${escapeHtml(student.email)}</strong></div><div class="identity-detail"><span>Phone</span><strong>${escapeHtml(student.phone || '—')}</strong></div><div class="identity-detail"><span>Department</span><strong>${escapeHtml(student.department)}</strong></div><div class="identity-detail"><span>Semester</span><strong>${student.semester}</strong></div><div class="identity-detail"><span>Enrollment</span><strong>${escapeHtml(student.status)}</strong></div></div></section>
      <div><div class="record-stat-grid"><div class="record-stat"><div class="record-stat-label">Current GPA</div><div class="record-stat-value">${Number(student.gpa || 0).toFixed(2)}</div><div class="record-stat-note">Out of 4.00</div></div><div class="record-stat"><div class="record-stat-label">Attendance</div><div class="record-stat-value">${attendanceRate(student.id)}%</div><div class="record-stat-note">Recorded classes</div></div><div class="record-stat"><div class="record-stat-label">Outstanding fees</div><div class="record-stat-value" style="font-size:17px">${money(unpaidTotal(student.id))}</div><div class="record-stat-note">Pending or overdue</div></div></div>
      <div class="record-section"><h3 class="record-section-title">Enrolled courses</h3><div class="course-mini-list">${courses.map((course) => `<div class="course-mini"><span class="course-code-chip">${escapeHtml(course.code.split('-')[0])}</span><div class="course-mini-main"><strong>${escapeHtml(course.title)}</strong><span>${escapeHtml(course.code)} · ${escapeHtml(course.teacher)}</span></div><span class="course-mini-meta">${course.credits} credits</span></div>`).join('') || '<div class="empty-state">No courses on record.</div>'}</div></div></div></div>
      <div class="dashboard-grid equal record-section"><section class="card"><div class="card-heading"><div><h3>Recent results</h3><p>${results.length} entries in your record</p></div></div>${latestResultsHTML(results.slice(0, 5))}</section><section class="card"><div class="card-heading"><div><h3>Fee statement</h3><p>${payments.length} payment entries</p></div></div><div class="course-mini-list">${payments.slice(0, 5).map((payment) => `<div class="course-mini"><span class="metric-icon ${payment.status === 'Paid' ? 'teal' : 'orange'}">${icon('receipt', 14)}</span><div class="course-mini-main"><strong>${escapeHtml(payment.description)}</strong><span>Due ${formatDate(payment.dueDate)}</span></div><span class="course-mini-meta">${money(payment.amount)}<br>${statusBadge(payment.status)}</span></div>`).join('') || '<div class="empty-state">No fee entries.</div>'}</div></section></div>`;
  }

  function modalOpen(title, body, wide = false) {
    const root = app.querySelector('#modal-root');
    if (!root) return;
    root.innerHTML = `<div class="modal-backdrop" data-action="close-modal"></div><section class="modal ${wide ? 'modal-wide' : ''}" role="dialog" aria-modal="true" aria-label="${escapeHtml(title)}"><header class="modal-header"><h3>${escapeHtml(title)}</h3><button class="modal-close" type="button" data-action="close-modal" aria-label="Close">${icon('close', 15)}</button></header><div class="modal-body">${body}</div></section>`;
    root.querySelector('.modal-close')?.focus();
  }

  function modalClose() {
    const root = app.querySelector('#modal-root');
    if (root) root.innerHTML = '';
  }

  function formField(label, name, value = '', type = 'text', options = {}) {
    const id = `field-${name}`;
    const attrs = `${options.required === false ? '' : 'required'} ${options.min != null ? `min="${options.min}"` : ''} ${options.max != null ? `max="${options.max}"` : ''} ${options.step ? `step="${options.step}"` : ''} ${options.placeholder ? `placeholder="${escapeHtml(options.placeholder)}"` : ''}`;
    return `<div class="form-row ${options.span ? 'span-2' : ''}"><label class="form-label" for="${id}">${label}</label><input class="field" id="${id}" name="${name}" type="${type}" value="${escapeHtml(value)}" ${attrs} /></div>`;
  }

  function selectField(label, name, options, selected = '') {
    return `<div class="form-row"><label class="form-label" for="field-${name}">${label}</label><select class="field" id="field-${name}" name="${name}" required>${options.map((option) => `<option value="${escapeHtml(option.value)}" ${String(option.value) === String(selected) ? 'selected' : ''}>${escapeHtml(option.label)}</option>`).join('')}</select></div>`;
  }

  function modalFormButtons() {
    return `<div class="modal-footer"><button class="btn btn-secondary" type="button" data-action="close-modal">Cancel</button><button class="btn btn-primary" type="submit">${icon('check', 13)}Save changes</button></div>`;
  }

  function studentForm(id = '') {
    if (session.role !== 'admin') return;
    const existing = db.students.find((student) => student.id === id);
    const student = existing || { name: '', email: '', program: db.programs[0]?.name || '', department: db.department.shortName, semester: 1, phone: '', status: 'Active' };
    const statusOptions = [{ value: 'Active', label: 'Active' }, { value: 'Inactive', label: 'Inactive' }];
    const programOptions = [...new Set([...db.programs.map((program) => program.name), student.program].filter(Boolean))].map((name) => ({ value: name, label: name }));
    modalOpen(existing ? 'Edit student profile' : 'Add student', `<form data-form="student" data-id="${escapeHtml(id)}"><div class="modal-form-grid">${formField('Full name', 'name', student.name, 'text', { placeholder: 'Student full name' })}${formField('Email address', 'email', student.email, 'email', { placeholder: 'student@campus.edu' })}${selectField('Academic program', 'program', programOptions, student.program)}${formField('Department code', 'department', student.department || db.department.shortName, 'text')}${formField('Semester', 'semester', student.semester, 'number', { min: 1, max: 12 })}${formField('Phone number', 'phone', student.phone, 'tel', { required: false, placeholder: '+880...' })}${selectField('Enrollment status', 'status', statusOptions, student.status)}${existing ? `<div class="form-row"><label class="form-label">Student ID</label><input class="field" value="${escapeHtml(student.id)}" disabled /></div>` : ''}</div><p class="modal-note" style="margin:13px 0 0">Student account access is demonstrated with the seeded student login. This form manages the academic profile only.</p>${modalFormButtons()}</form>`);
  }

  function courseForm(code = '') {
    if (session.role !== 'admin') return;
    const existing = db.courses.find((course) => course.code === code);
    const course = existing || { code: '', title: '', teacher: '', schedule: '', credits: 3, department: db.department.shortName };
    modalOpen(existing ? 'Edit course' : 'Create course', `<form data-form="course" data-id="${escapeHtml(code)}"><div class="modal-form-grid">${formField('Course code', 'code', course.code, 'text', { placeholder: 'e.g. CSE-320' })}${formField('Course title', 'title', course.title, 'text', { placeholder: 'Course title' })}${formField('Department', 'department', course.department, 'text', { placeholder: 'Department' })}${formField('Instructor', 'teacher', course.teacher, 'text', { placeholder: 'Teacher name' })}${formField('Class schedule', 'schedule', course.schedule, 'text', { placeholder: 'Sun · 10:00 AM', span: true })}${formField('Credits', 'credits', course.credits, 'number', { min: 1, max: 6 })}</div><p class="modal-note" style="margin:13px 0 0">New courses are enrolled to all active student profiles in this demo. You can refine enrollment logic in the backend version.</p>${modalFormButtons()}</form>`);
  }

  function allowedCoursesForEntry() {
    return session.role === 'teacher' ? coursesForUser() : db.courses;
  }

  function resultForm(id = '') {
    if (session.role === 'student') return;
    const existing = db.results.find((result) => result.id === id);
    const courseOptions = allowedCoursesForEntry().map((course) => ({ value: course.code, label: `${course.code} · ${course.title}` }));
    const studentOptions = db.students.map((student) => ({ value: student.id, label: `${student.name} · ${student.id}` }));
    const termOptions = ['Fall 2026', 'Spring 2026', 'Summer 2026', 'Fall 2025'].map((term) => ({ value: term, label: term }));
    const body = `<form data-form="result" data-id="${escapeHtml(id)}"><div class="modal-form-grid">${selectField('Student', 'studentId', studentOptions, existing?.studentId || db.students[0]?.id)}${selectField('Course', 'courseCode', courseOptions, existing?.courseCode || courseOptions[0]?.value)}${selectField('Term', 'term', termOptions, existing?.term || termOptions[0]?.value)}${formField('Score (%)', 'score', existing?.score ?? '', 'number', { min: 0, max: 100, step: '0.1', placeholder: '0–100' })}</div><p class="modal-note" style="margin:13px 0 0">The letter grade is calculated automatically using the grade bands listed on the Results page.</p>${modalFormButtons()}</form>`;
    modalOpen(existing ? 'Edit result' : 'Enter student result', body);
  }

  function paymentForm() {
    if (session.role !== 'admin') return;
    const studentOptions = db.students.map((student) => ({ value: student.id, label: `${student.name} · ${student.id}` }));
    const body = `<form data-form="payment"><div class="modal-form-grid">${selectField('Student', 'studentId', studentOptions, db.students[0]?.id)}${formField('Fee amount (BDT)', 'amount', '', 'number', { min: 1, step: 1, placeholder: 'e.g. 4500' })}${formField('Description', 'description', '', 'text', { placeholder: 'Tuition, lab fee, etc.', span: true })}${formField('Due date', 'dueDate', today, 'date')}${selectField('Payment status', 'status', [{ value: 'Pending', label: 'Pending' }, { value: 'Overdue', label: 'Overdue' }, { value: 'Paid', label: 'Paid' }], 'Pending')}</div><p class="modal-note" style="margin:13px 0 0">This is a fee ledger entry only. No online payment processor is connected.</p>${modalFormButtons()}</form>`;
    modalOpen('Add fee record', body);
  }

  function departmentForm() {
    if (session.role !== 'admin') return;
    const d = db.department;
    const body = `<form data-form="department"><div class="modal-form-grid">${formField('Department name', 'name', d.name, 'text', { span: true })}${formField('Short name / code', 'shortName', d.shortName, 'text')}${formField('Campus', 'campus', d.campus, 'text')}${formField('Building', 'building', d.building, 'text')}${formField('Office / room', 'office', d.office, 'text')}${formField('Department head', 'head', d.head, 'text')}${formField('Department email', 'email', d.email, 'email')}${formField('Phone', 'phone', d.phone, 'tel')}${formField('Vision / mission', 'vision', d.vision, 'text', { span: true })}</div>${modalFormButtons()}</form>`;
    modalOpen('Edit department profile', body);
  }

  function facultyForm(id = '') {
    if (session.role !== 'admin') return;
    const existing = db.faculty.find((person) => person.id === id);
    const person = existing || { name: '', title: '', email: '', phone: '', type: 'Faculty', office: '', status: 'Active' };
    const body = `<form data-form="faculty" data-id="${escapeHtml(id)}"><div class="modal-form-grid">${formField('Full name', 'name', person.name, 'text', { placeholder: 'Name and title' })}${formField('Position / title', 'title', person.title, 'text', { placeholder: 'e.g. Lecturer' })}${formField('Email address', 'email', person.email, 'email')}${formField('Phone', 'phone', person.phone, 'tel', { required: false })}${selectField('Team type', 'type', [{ value: 'Faculty', label: 'Faculty' }, { value: 'Staff', label: 'Department staff' }], person.type)}${formField('Office / lab', 'office', person.office, 'text')}${selectField('Status', 'status', [{ value: 'Active', label: 'Active' }, { value: 'On leave', label: 'On leave' }, { value: 'Inactive', label: 'Inactive' }], person.status)}</div><p class="modal-note" style="margin:13px 0 0">This manages the department directory. Demo sign-in accounts are configured separately.</p>${modalFormButtons()}</form>`;
    modalOpen(existing ? 'Edit team member' : 'Add faculty or staff', body);
  }

  function programForm(id = '') {
    if (session.role !== 'admin') return;
    const existing = db.programs.find((program) => program.id === id);
    const program = existing || { name: '', level: 'Undergraduate', duration: '', credits: 120, status: 'Active', coordinator: db.faculty[0]?.name || '' };
    const body = `<form data-form="program" data-id="${escapeHtml(id)}"><div class="modal-form-grid">${formField('Program name', 'name', program.name, 'text', { span: true })}${selectField('Level', 'level', [{ value: 'Undergraduate', label: 'Undergraduate' }, { value: 'Graduate', label: 'Graduate' }, { value: 'Diploma', label: 'Diploma / certificate' }], program.level)}${formField('Duration', 'duration', program.duration, 'text', { placeholder: 'e.g. 4 years' })}${formField('Credit requirement', 'credits', program.credits, 'number', { min: 1, max: 300 })}${selectField('Coordinator', 'coordinator', db.faculty.filter((person) => person.type === 'Faculty').map((person) => ({ value: person.name, label: person.name })), program.coordinator)}${selectField('Status', 'status', [{ value: 'Active', label: 'Active' }, { value: 'Planning', label: 'Planning' }, { value: 'Paused', label: 'Paused' }], program.status)}</div>${modalFormButtons()}</form>`;
    modalOpen(existing ? 'Edit academic program' : 'Add academic program', body);
  }

  function timetableForm(id = '') {
    if (session.role !== 'admin') return;
    const existing = db.timetable.find((item) => item.id === id);
    const item = existing || { courseCode: db.courses[0]?.code || '', day: 'Sunday', start: '09:00', end: '10:30', room: '', teacher: db.faculty.find((person) => person.type === 'Faculty')?.name || '' };
    const courseOptions = db.courses.map((course) => ({ value: course.code, label: `${course.code} · ${course.title}` }));
    const teachers = [...new Set([...db.faculty.filter((person) => person.type === 'Faculty').map((person) => person.name), item.teacher].filter(Boolean))].map((name) => ({ value: name, label: name }));
    const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'].map((day) => ({ value: day, label: day }));
    const body = `<form data-form="timetable" data-id="${escapeHtml(id)}"><div class="modal-form-grid">${selectField('Course', 'courseCode', courseOptions, item.courseCode)}${selectField('Day', 'day', days, item.day)}${formField('Start time', 'start', item.start, 'time')}${formField('End time', 'end', item.end, 'time')}${selectField('Instructor', 'teacher', teachers, item.teacher)}${formField('Room / lab', 'room', item.room, 'text', { placeholder: 'e.g. CSE Lab 1' })}</div>${modalFormButtons()}</form>`;
    modalOpen(existing ? 'Edit timetable slot' : 'Add class to timetable', body);
  }

  function budgetForm(id = '') {
    if (session.role !== 'admin') return;
    const existing = db.budget.find((item) => item.id === id);
    const item = existing || { category: '', description: '', allocated: '', spent: 0, period: 'FY 2026', status: 'Active' };
    const body = `<form data-form="budget" data-id="${escapeHtml(id)}"><div class="modal-form-grid">${formField('Budget category', 'category', item.category, 'text', { placeholder: 'Teaching, research, equipment…' })}${formField('Financial period', 'period', item.period, 'text', { placeholder: 'FY 2026' })}${formField('Description', 'description', item.description, 'text', { span: true })}${formField('Allocated amount (BDT)', 'allocated', item.allocated, 'number', { min: 0, step: 1 })}${formField('Spent to date (BDT)', 'spent', item.spent, 'number', { min: 0, step: 1 })}${selectField('Status', 'status', [{ value: 'Active', label: 'Active' }, { value: 'Pending approval', label: 'Pending approval' }, { value: 'Closed', label: 'Closed' }], item.status)}</div>${modalFormButtons()}</form>`;
    modalOpen(existing ? 'Edit budget line' : 'Add budget allocation', body);
  }

  function resourceForm(id = '') {
    if (session.role !== 'admin') return;
    const existing = db.resources.find((resource) => resource.id === id);
    const resource = existing || { name: '', category: '', location: '', quantity: 1, condition: 'Good' };
    const body = `<form data-form="resource" data-id="${escapeHtml(id)}"><div class="modal-form-grid">${formField('Resource name', 'name', resource.name, 'text')}${formField('Category', 'category', resource.category, 'text', { placeholder: 'Lab equipment, furniture…' })}${formField('Location', 'location', resource.location, 'text')}${formField('Quantity', 'quantity', resource.quantity, 'number', { min: 0, step: 1 })}${selectField('Condition', 'condition', [{ value: 'Good', label: 'Good' }, { value: 'Service due', label: 'Service due' }, { value: 'Needs repair', label: 'Needs repair' }], resource.condition)}</div>${modalFormButtons()}</form>`;
    modalOpen(existing ? 'Edit department resource' : 'Add department resource', body);
  }

  function noticeForm(id = '') {
    if (session.role !== 'admin') return;
    const existing = db.notices.find((notice) => notice.id === id);
    const notice = existing || { title: '', category: 'Academic', date: today, content: '', author: session.name, status: 'Published' };
    const body = `<form data-form="notice" data-id="${escapeHtml(id)}"><div class="modal-form-grid">${formField('Notice title', 'title', notice.title, 'text', { span: true })}${selectField('Category', 'category', [{ value: 'Academic', label: 'Academic' }, { value: 'Event', label: 'Event' }, { value: 'Research', label: 'Research' }, { value: 'General', label: 'General' }], notice.category)}${formField('Date', 'date', notice.date, 'date')}${formField('Posted by', 'author', notice.author, 'text')}${selectField('Visibility', 'status', [{ value: 'Published', label: 'Published' }, { value: 'Draft', label: 'Draft' }], notice.status)}<div class="form-row span-2"><label class="form-label" for="field-content">Message</label><textarea class="field textarea-field" id="field-content" name="content" required>${escapeHtml(notice.content)}</textarea></div></div>${modalFormButtons()}</form>`;
    modalOpen(existing ? 'Edit department notice' : 'Publish department notice', body);
  }

  function recordModal(studentId) {
    const student = studentById(studentId);
    if (!student) return;
    const results = getResults(student.id).slice().sort((a, b) => String(b.term).localeCompare(String(a.term)));
    const payments = db.payments.filter((payment) => payment.studentId === student.id);
    const courses = db.courses.filter((course) => course.studentIds?.includes(student.id));
    const recentAttendance = db.attendance.filter((item) => item.studentId === student.id).sort((a, b) => String(b.date).localeCompare(String(a.date))).slice(0, 5);
    const body = `<div class="modal-summary"><span class="avatar">${initials(student.name)}</span><div><h4>${escapeHtml(student.name)}</h4><p>${escapeHtml(student.id)} · ${escapeHtml(student.program)}</p></div><span style="margin-left:auto">${statusBadge(student.status)}</span></div>
      <div class="record-stat-grid" style="margin-top:14px"><div class="record-stat"><div class="record-stat-label">GPA</div><div class="record-stat-value">${Number(student.gpa || 0).toFixed(2)}</div></div><div class="record-stat"><div class="record-stat-label">Attendance</div><div class="record-stat-value">${attendanceRate(student.id)}%</div></div><div class="record-stat"><div class="record-stat-label">Outstanding</div><div class="record-stat-value" style="font-size:15px">${money(unpaidTotal(student.id))}</div></div></div>
      <div class="record-section"><h4 class="record-section-title">Contact and enrollment</h4><div class="modal-note">${icon('mail', 12)} ${escapeHtml(student.email)} &nbsp; · &nbsp; ${icon('phone', 12)} ${escapeHtml(student.phone || '—')}<br><br>${escapeHtml(student.department)} · Semester ${student.semester} · ${courses.length} enrolled courses</div></div>
      <div class="record-section"><h4 class="record-section-title">Recent results</h4>${latestResultsHTML(results.slice(0, 4))}</div>
      <div class="record-section"><h4 class="record-section-title">Recent attendance</h4>${recentAttendance.length ? `<div class="course-mini-list">${recentAttendance.map((item) => `<div class="course-mini"><span class="metric-icon teal">${icon('calendar', 14)}</span><div class="course-mini-main"><strong>${escapeHtml(courseByCode(item.courseCode)?.title || item.courseCode)}</strong><span>${formatDate(item.date)}</span></div>${statusBadge(item.status)}</div>`).join('')}</div>` : '<div class="modal-note">No attendance records.</div>'}</div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-action="close-modal">Close</button><button type="button" class="btn btn-primary" data-action="print-record">${icon('print', 13)}Print record</button></div>`;
    modalOpen('Academic record', body, true);
  }

  function courseModal(code) {
    const course = courseByCode(code);
    if (!course) return;
    const roster = db.students.filter((student) => course.studentIds?.includes(student.id));
    const body = `<div class="modal-summary"><span class="course-code-chip">${escapeHtml(course.code.split('-')[0])}</span><div><h4>${escapeHtml(course.title)}</h4><p>${escapeHtml(course.code)} · ${escapeHtml(course.department)} · ${course.credits} credits</p></div></div><div class="record-stat-grid" style="margin-top:14px"><div class="record-stat"><div class="record-stat-label">Instructor</div><div class="record-stat-value" style="font-size:13px">${escapeHtml(course.teacher)}</div></div><div class="record-stat"><div class="record-stat-label">Schedule</div><div class="record-stat-value" style="font-size:13px">${escapeHtml(course.schedule)}</div></div><div class="record-stat"><div class="record-stat-label">Students</div><div class="record-stat-value">${roster.length}</div></div></div><div class="record-section"><h4 class="record-section-title">Enrolled roster</h4><div class="table-scroll"><table><thead><tr><th>Student</th><th>Program</th><th>Status</th></tr></thead><tbody>${roster.map((student, index) => `<tr><td>${studentCell(student, index)}</td><td>${escapeHtml(student.program)}</td><td>${statusBadge(student.status)}</td></tr>`).join('') || '<tr><td colspan="3" class="empty-state">No students enrolled.</td></tr>'}</tbody></table></div></div>`;
    modalOpen('Course details', body, true);
  }

  function saveAttendance() {
    if (session.role === 'student') return;
    const course = courseByCode(attendanceCourse);
    if (!course) { showToast('Choose a course before saving attendance.', 'error'); return; }
    const selections = [...app.querySelectorAll('[data-student-mark]')];
    if (!selections.length) { showToast('There are no students in this course roster.', 'error'); return; }
    if (selections.some((select) => !select.value)) { showToast('Select an attendance status for every student.', 'error'); return; }
    const studentIds = new Set(selections.map((select) => select.dataset.studentMark));
    db.attendance = db.attendance.filter((item) => !(item.courseCode === attendanceCourse && item.date === attendanceDate && studentIds.has(item.studentId)));
    selections.forEach((select) => db.attendance.push({ id: makeId('ATT'), studentId: select.dataset.studentMark, courseCode: attendanceCourse, date: attendanceDate, status: select.value }));
    persistData();
    refreshPage();
    showToast(`Attendance saved for ${selections.length} students.`, 'success');
  }

  function updateStudentGpa(studentId) {
    const student = studentById(studentId);
    if (!student) return;
    const results = getResults(studentId);
    student.gpa = results.length
      ? Number((results.reduce((sum, result) => sum + gradePoints(result.grade), 0) / results.length).toFixed(2))
      : 0;
  }

  function generatedStudentId() {
    let suffix = db.students.length + 1;
    let value = `STU-26${String(suffix).padStart(3, '0')}`;
    while (db.students.some((student) => student.id === value)) {
      suffix += 1;
      value = `STU-26${String(suffix).padStart(3, '0')}`;
    }
    return value;
  }

  function submitForm(form) {
    const type = form.dataset.form;
    if (type === 'login') {
      const values = new FormData(form);
      const email = String(values.get('email') || '').trim().toLowerCase();
      const password = String(values.get('password') || '');
      const user = Object.values(DEMO_USERS).find((candidate) => candidate.email === email && candidate.password === password);
      if (!user) {
        loginError = 'Email or password is incorrect. Try one of the demo accounts below.';
        renderLogin();
        return;
      }
      establishSession(user);
      return;
    }
    const values = new FormData(form);
    const value = (key) => String(values.get(key) ?? '').trim();
    if (type === 'student' && session.role === 'admin') {
      const id = form.dataset.id;
      const existing = db.students.find((item) => item.id === id);
      const email = value('email');
      if (db.students.some((item) => item.email.toLowerCase() === email.toLowerCase() && item.id !== id)) { showToast('That email address is already in the directory.', 'error'); return; }
      const record = { id: existing?.id || generatedStudentId(), name: value('name'), email, program: value('program'), department: value('department'), semester: Number(value('semester')), phone: value('phone'), status: value('status'), gpa: existing?.gpa ?? 0 };
      if (existing) Object.assign(existing, record); else db.students.unshift(record);
      if (!existing) db.courses.forEach((course) => { if (course.studentIds) course.studentIds.push(record.id); });
      persistData(); modalClose(); refreshPage(); showToast(existing ? 'Student profile updated.' : 'Student added to the directory.', 'success'); return;
    }
    if (type === 'course' && session.role === 'admin') {
      const id = form.dataset.id;
      const existing = db.courses.find((item) => item.code === id);
      const code = value('code').toUpperCase();
      if (db.courses.some((item) => item.code.toLowerCase() === code.toLowerCase() && item.code !== id)) { showToast('A course with that code already exists.', 'error'); return; }
      const record = { code, title: value('title'), department: value('department'), teacher: value('teacher'), schedule: value('schedule'), credits: Number(value('credits')), studentIds: existing?.studentIds || db.students.filter((student) => student.status === 'Active').map((student) => student.id) };
      if (existing) {
        Object.assign(existing, record);
        if (id !== code) {
          db.attendance.forEach((item) => { if (item.courseCode === id) item.courseCode = code; });
          db.results.forEach((item) => { if (item.courseCode === id) item.courseCode = code; });
          if (attendanceCourse === id) attendanceCourse = code;
        }
      } else db.courses.unshift(record);
      persistData(); modalClose(); refreshPage(); showToast(existing ? 'Course details updated.' : 'Course created.', 'success'); return;
    }
    if (type === 'result' && session.role !== 'student') {
      const id = form.dataset.id;
      const existing = db.results.find((item) => item.id === id);
      const previousStudentId = existing?.studentId;
      const course = courseByCode(value('courseCode'));
      if (!course || (session.role === 'teacher' && !coursesForUser().some((item) => item.code === course.code))) { showToast('You can only enter results for your assigned courses.', 'error'); return; }
      const score = Number(value('score'));
      const record = { id: existing?.id || makeId('RES'), studentId: value('studentId'), courseCode: course.code, term: value('term'), score, grade: gradeFor(score) };
      if (existing) Object.assign(existing, record); else db.results.unshift(record);
      updateStudentGpa(record.studentId);
      if (previousStudentId && previousStudentId !== record.studentId) updateStudentGpa(previousStudentId);
      persistData(); modalClose(); refreshPage(); showToast(existing ? 'Result updated.' : 'Result recorded.', 'success'); return;
    }
    if (type === 'payment' && session.role === 'admin') {
      const status = value('status');
      const record = { id: makeId('PAY'), studentId: value('studentId'), description: value('description'), amount: Number(value('amount')), dueDate: value('dueDate'), status };
      if (status === 'Paid') record.paidDate = today;
      db.payments.unshift(record);
      persistData(); modalClose(); refreshPage(); showToast('Fee record added.', 'success'); return;
    }
    if (type === 'department' && session.role === 'admin') {
      const previousCode = db.department.shortName;
      Object.assign(db.department, { name: value('name'), shortName: value('shortName').toUpperCase(), campus: value('campus'), building: value('building'), office: value('office'), head: value('head'), email: value('email'), phone: value('phone'), vision: value('vision') });
      if (previousCode !== db.department.shortName) {
        db.students.forEach((student) => { if (student.department === previousCode) student.department = db.department.shortName; });
        db.courses.forEach((course) => { if (course.department === previousCode) course.department = db.department.shortName; });
      }
      persistData(); modalClose(); render(); showToast('Department profile updated.', 'success'); return;
    }
    if (type === 'faculty' && session.role === 'admin') {
      const id = form.dataset.id;
      const existing = db.faculty.find((person) => person.id === id);
      const email = value('email');
      if (db.faculty.some((person) => person.email.toLowerCase() === email.toLowerCase() && person.id !== id)) { showToast('That email is already in the department directory.', 'error'); return; }
      const record = { id: existing?.id || makeId(value('type') === 'Staff' ? 'STF' : 'FAC'), name: value('name'), title: value('title'), email, phone: value('phone'), type: value('type'), office: value('office'), status: value('status') };
      if (existing) Object.assign(existing, record); else db.faculty.unshift(record);
      persistData(); modalClose(); refreshPage(); showToast(existing ? 'Department directory updated.' : 'Team member added.', 'success'); return;
    }
    if (type === 'program' && session.role === 'admin') {
      const id = form.dataset.id;
      const existing = db.programs.find((program) => program.id === id);
      const oldName = existing?.name;
      const name = value('name');
      if (db.programs.some((program) => program.name.toLowerCase() === name.toLowerCase() && program.id !== id)) { showToast('A program with that name already exists.', 'error'); return; }
      const record = { id: existing?.id || makeId('PRG'), name, level: value('level'), duration: value('duration'), credits: Number(value('credits')), status: value('status'), coordinator: value('coordinator') };
      if (existing) Object.assign(existing, record); else db.programs.unshift(record);
      if (oldName && oldName !== name) db.students.forEach((student) => { if (student.program === oldName) student.program = name; });
      persistData(); modalClose(); refreshPage(); showToast(existing ? 'Academic program updated.' : 'Academic program added.', 'success'); return;
    }
    if (type === 'timetable' && session.role === 'admin') {
      const id = form.dataset.id;
      const existing = db.timetable.find((item) => item.id === id);
      const start = value('start');
      const end = value('end');
      if (start >= end) { showToast('End time must be later than start time.', 'error'); return; }
      const record = { id: existing?.id || makeId('TIM'), courseCode: value('courseCode'), day: value('day'), start, end, room: value('room'), teacher: value('teacher') };
      if (existing) Object.assign(existing, record); else db.timetable.push(record);
      const course = courseByCode(record.courseCode);
      if (course) { course.teacher = record.teacher; course.schedule = `${record.day.slice(0, 3)} · ${formatTime(record.start)}`; }
      persistData(); modalClose(); refreshPage(); showToast(existing ? 'Timetable slot updated.' : 'Class slot added.', 'success'); return;
    }
    if (type === 'budget' && session.role === 'admin') {
      const id = form.dataset.id;
      const existing = db.budget.find((item) => item.id === id);
      const allocated = Number(value('allocated'));
      const spent = Number(value('spent'));
      if (spent > allocated) { showToast('Spent amount cannot exceed the allocated amount.', 'error'); return; }
      const record = { id: existing?.id || makeId('BUD'), category: value('category'), description: value('description'), allocated, spent, period: value('period'), status: value('status') };
      if (existing) Object.assign(existing, record); else db.budget.unshift(record);
      persistData(); modalClose(); refreshPage(); showToast(existing ? 'Budget line updated.' : 'Budget allocation added.', 'success'); return;
    }
    if (type === 'resource' && session.role === 'admin') {
      const id = form.dataset.id;
      const existing = db.resources.find((item) => item.id === id);
      const record = { id: existing?.id || makeId('AST'), name: value('name'), category: value('category'), location: value('location'), quantity: Number(value('quantity')), condition: value('condition') };
      if (existing) Object.assign(existing, record); else db.resources.unshift(record);
      persistData(); modalClose(); refreshPage(); showToast(existing ? 'Resource updated.' : 'Resource added to the register.', 'success'); return;
    }
    if (type === 'notice' && session.role === 'admin') {
      const id = form.dataset.id;
      const existing = db.notices.find((item) => item.id === id);
      const record = { id: existing?.id || makeId('NOT'), title: value('title'), category: value('category'), date: value('date'), content: value('content'), author: value('author'), status: value('status') };
      if (existing) Object.assign(existing, record); else db.notices.unshift(record);
      persistData(); modalClose(); refreshPage(); showToast(existing ? 'Notice updated.' : record.status === 'Published' ? 'Department notice published.' : 'Notice saved as draft.', 'success');
    }
  }

  function establishSession(user) {
    session = { email: user.email, role: user.role, name: user.name, studentId: user.studentId || null };
    try { localStorage.setItem(SESSION_KEY, JSON.stringify(session)); } catch (_) { /* session lasts this tab */ }
    route = 'dashboard';
    attendanceCourse = '';
    loginError = '';
    render();
  }

  function showToast(message, kind = '') {
    if (!toastRegion) return;
    const toast = document.createElement('div');
    toast.className = `toast ${kind}`;
    toast.innerHTML = `${icon(kind === 'error' ? 'help' : 'check', 15)}<span>${escapeHtml(message)}</span>`;
    toastRegion.appendChild(toast);
    window.setTimeout(() => toast.remove(), 3400);
  }

  function resetDemo() {
    if (!window.confirm('Reset all browser demo changes and restore the sample data?')) return;
    db = seedData();
    persistData();
    attendanceCourse = '';
    if (session) {
      route = 'dashboard';
      render();
      showToast('Sample data has been restored.', 'success');
    } else {
      loginError = '';
      renderLogin();
      showToast('Sample data has been restored.', 'success');
    }
  }

  function deleteStudent(id) {
    if (session.role !== 'admin') return;
    const student = studentById(id);
    if (!student || !window.confirm(`Delete ${student.name} and their associated attendance, results and fee records?`)) return;
    db.students = db.students.filter((item) => item.id !== id);
    db.attendance = db.attendance.filter((item) => item.studentId !== id);
    db.results = db.results.filter((item) => item.studentId !== id);
    db.payments = db.payments.filter((item) => item.studentId !== id);
    db.courses.forEach((course) => { course.studentIds = (course.studentIds || []).filter((studentId) => studentId !== id); });
    persistData(); refreshPage(); showToast('Student and linked records deleted.', 'success');
  }

  function deleteCourse(code) {
    if (session.role !== 'admin') return;
    const course = courseByCode(code);
    if (!course || !window.confirm(`Delete ${course.code} · ${course.title} and its attendance and result entries?`)) return;
    db.courses = db.courses.filter((item) => item.code !== code);
    db.attendance = db.attendance.filter((item) => item.courseCode !== code);
    db.results = db.results.filter((item) => item.courseCode !== code);
    if (attendanceCourse === code) attendanceCourse = '';
    persistData(); refreshPage(); showToast('Course and linked records deleted.', 'success');
  }

  function deleteResult(id) {
    if (session.role === 'student') return;
    const result = db.results.find((item) => item.id === id);
    if (!result || !window.confirm('Delete this result entry?')) return;
    const studentId = result.studentId;
    db.results = db.results.filter((item) => item.id !== id);
    updateStudentGpa(studentId);
    persistData(); refreshPage(); showToast('Result deleted.', 'success');
  }

  function deleteFaculty(id) {
    if (session.role !== 'admin') return;
    const person = db.faculty.find((item) => item.id === id);
    if (!person || !window.confirm(`Remove ${person.name} from the department directory?`)) return;
    db.faculty = db.faculty.filter((item) => item.id !== id);
    if (db.department.head === person.name) db.department.head = 'To be assigned';
    db.programs.forEach((program) => { if (program.coordinator === person.name) program.coordinator = 'To be assigned'; });
    persistData(); refreshPage(); showToast('Team member removed from the directory.', 'success');
  }

  function deleteProgram(id) {
    if (session.role !== 'admin') return;
    const program = db.programs.find((item) => item.id === id);
    if (!program) return;
    const enrolled = db.students.filter((student) => student.program === program.name).length;
    if (enrolled) { showToast(`This program still has ${enrolled} student record(s). Update their program before deleting it.`, 'error'); return; }
    if (!window.confirm(`Delete the ${program.name} program?`)) return;
    db.programs = db.programs.filter((item) => item.id !== id);
    persistData(); refreshPage(); showToast('Academic program deleted.', 'success');
  }

  function deleteTimetable(id) {
    if (session.role !== 'admin') return;
    const item = db.timetable.find((entry) => entry.id === id);
    if (!item || !window.confirm(`Remove the ${item.courseCode} class slot on ${item.day}?`)) return;
    db.timetable = db.timetable.filter((entry) => entry.id !== id);
    persistData(); refreshPage(); showToast('Class slot removed from the timetable.', 'success');
  }

  function deleteBudget(id) {
    if (session.role !== 'admin') return;
    const item = db.budget.find((entry) => entry.id === id);
    if (!item || !window.confirm(`Delete the ${item.category} budget line?`)) return;
    db.budget = db.budget.filter((entry) => entry.id !== id);
    persistData(); refreshPage(); showToast('Budget line deleted.', 'success');
  }

  function deleteResource(id) {
    if (session.role !== 'admin') return;
    const item = db.resources.find((entry) => entry.id === id);
    if (!item || !window.confirm(`Remove ${item.name} from the asset register?`)) return;
    db.resources = db.resources.filter((entry) => entry.id !== id);
    persistData(); refreshPage(); showToast('Resource removed from the register.', 'success');
  }

  function deleteNotice(id) {
    if (session.role !== 'admin') return;
    const item = db.notices.find((entry) => entry.id === id);
    if (!item || !window.confirm(`Delete the notice “${item.title}”?`)) return;
    db.notices = db.notices.filter((entry) => entry.id !== id);
    persistData(); refreshPage(); showToast('Department notice deleted.', 'success');
  }

  function approveBudget(id) {
    if (session.role !== 'admin') return;
    const item = db.budget.find((entry) => entry.id === id);
    if (!item) return;
    item.status = 'Active';
    persistData(); refreshPage(); showToast('Budget request approved and moved to active allocation.', 'success');
  }

  function markPaymentPaid(id, simulate = false) {
    const payment = db.payments.find((item) => item.id === id);
    if (!payment) return;
    if (simulate && payment.studentId !== activeStudent().id) return;
    if (!simulate && session.role !== 'admin') return;
    payment.status = 'Paid';
    payment.paidDate = today;
    persistData();
    if (app.querySelector('#modal-root')?.innerHTML) {
      modalClose();
      refreshPage();
    } else refreshPage();
    showToast(simulate ? 'Demo payment marked as paid—no money was charged.' : 'Payment status updated to paid.', 'success');
  }

  app.addEventListener('click', (event) => {
    const target = event.target.closest('[data-route], [data-action], [data-demo-login]');
    if (!target) return;
    if (target.dataset.demoLogin) {
      const user = DEMO_USERS[target.dataset.demoLogin];
      if (user) establishSession(user);
      return;
    }
    if (target.dataset.route) {
      const allowed = NAV[session?.role] || [];
      if (!allowed.some((item) => item[0] === target.dataset.route)) return;
      route = target.dataset.route;
      app.querySelector('.sidebar')?.classList.remove('open');
      app.querySelector('.sidebar-scrim')?.classList.remove('open');
      render();
      return;
    }
    const action = target.dataset.action;
    switch (action) {
      case 'signout':
        try { localStorage.removeItem(SESSION_KEY); } catch (_) { /* noop */ }
        session = null; route = 'dashboard'; loginError = ''; render(); break;
      case 'toggle-sidebar': {
        const sidebar = app.querySelector('.sidebar');
        const scrim = app.querySelector('.sidebar-scrim');
        sidebar?.classList.toggle('open'); scrim?.classList.toggle('open'); break;
      }
      case 'close-sidebar':
        app.querySelector('.sidebar')?.classList.remove('open');
        app.querySelector('.sidebar-scrim')?.classList.remove('open'); break;
      case 'close-modal':
        if (target.classList.contains('modal-backdrop') || target.closest('.modal-close') || target.closest('[data-action="close-modal"]')) modalClose();
        break;
      case 'reset-demo': resetDemo(); break;
      case 'edit-department': departmentForm(); break;
      case 'add-faculty': facultyForm(); break;
      case 'edit-faculty': facultyForm(target.dataset.id); break;
      case 'delete-faculty': deleteFaculty(target.dataset.id); break;
      case 'add-program': programForm(); break;
      case 'edit-program': programForm(target.dataset.id); break;
      case 'delete-program': deleteProgram(target.dataset.id); break;
      case 'add-timetable': timetableForm(); break;
      case 'edit-timetable': timetableForm(target.dataset.id); break;
      case 'delete-timetable': deleteTimetable(target.dataset.id); break;
      case 'add-budget': budgetForm(); break;
      case 'edit-budget': budgetForm(target.dataset.id); break;
      case 'delete-budget': deleteBudget(target.dataset.id); break;
      case 'approve-budget': approveBudget(target.dataset.id); break;
      case 'add-resource': resourceForm(); break;
      case 'edit-resource': resourceForm(target.dataset.id); break;
      case 'delete-resource': deleteResource(target.dataset.id); break;
      case 'add-notice': noticeForm(); break;
      case 'edit-notice': noticeForm(target.dataset.id); break;
      case 'delete-notice': deleteNotice(target.dataset.id); break;
      case 'add-student': studentForm(); break;
      case 'edit-student': studentForm(target.dataset.id); break;
      case 'delete-student': deleteStudent(target.dataset.id); break;
      case 'add-course': courseForm(); break;
      case 'edit-course': courseForm(target.dataset.id); break;
      case 'delete-course': deleteCourse(target.dataset.id); break;
      case 'view-record': recordModal(target.dataset.id); break;
      case 'view-course': courseModal(target.dataset.id); break;
      case 'add-result': resultForm(); break;
      case 'edit-result': resultForm(target.dataset.id); break;
      case 'delete-result': deleteResult(target.dataset.id); break;
      case 'add-payment': paymentForm(); break;
      case 'delete-payment': {
        const payment = db.payments.find((item) => item.id === target.dataset.id);
        if (session.role === 'admin' && payment && window.confirm(`Delete the ${payment.description} fee entry?`)) {
          db.payments = db.payments.filter((item) => item.id !== payment.id);
          persistData(); refreshPage(); showToast('Fee record deleted.', 'success');
        }
        break;
      }
      case 'mark-paid': markPaymentPaid(target.dataset.id, false); break;
      case 'student-pay': markPaymentPaid(target.dataset.id, true); break;
      case 'save-attendance': saveAttendance(); break;
      case 'mark-all-present':
        app.querySelectorAll('[data-student-mark]').forEach((select) => { select.value = 'present'; });
        break;
      case 'print-record': window.print(); break;
    }
  });

  app.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-form]');
    if (!form) return;
    event.preventDefault();
    submitForm(form);
  });

  app.addEventListener('change', (event) => {
    if (event.target.matches('[data-course-select]')) {
      attendanceCourse = event.target.value;
      refreshPage();
    }
    if (event.target.matches('[data-attendance-date]')) {
      attendanceDate = event.target.value || today;
      refreshPage();
    }
  });

  app.addEventListener('input', (event) => {
    if (!event.target.matches('[data-search-table]')) return;
    const query = event.target.value.trim().toLowerCase();
    app.querySelectorAll('.searchable-row').forEach((row) => {
      row.hidden = !row.textContent.toLowerCase().includes(query);
    });
  });

  render();
})();
