/**
 * Browser Data Store for Student Fee Management System (GitHub Pages & Offline Mode)
 * Keeps student fee records, uploaded slip previews, and admin verification state
 * persistent in localStorage when hosted on static platforms like GitHub Pages.
 */
(function (global) {
  const STORAGE_KEY = "sfms_students_v1";
  const SESSION_KEY = "sfms_admin_session_v1";

  const DEFAULT_STUDENTS = [
    {
      reg_number: "DEMO001",
      name: "Demo Student One",
      branch: "CSE",
      semester: "3-2",
      student_type: "Day Scholar",
      fee_type: "Tuition fee",
      amount: 50000,
      PaidAmount: 20000,
      due_amount: 30000,
      utr_number: "DEMO-UTR-001",
      phone: "9000000001",
      verification_status: "Submitted",
      uploaded_at: "2026-01-10 10:30:00",
      image_data_url: ""
    },
    {
      reg_number: "DEMO002",
      name: "Demo Student Two",
      branch: "ECE",
      semester: "4-1",
      student_type: "Hosteler",
      fee_type: "Hostel Fee",
      amount: 40000,
      PaidAmount: 40000,
      due_amount: 0,
      utr_number: "DEMO-UTR-002",
      phone: "9000000002",
      verification_status: "Verified",
      uploaded_at: "2026-01-12 11:15:00",
      image_data_url: ""
    },
    {
      reg_number: "DEMO003",
      name: "Demo Student Three",
      branch: "CAI",
      semester: "3-2",
      student_type: "Day Scholar",
      fee_type: "Tuition fee",
      amount: 60000,
      PaidAmount: 0,
      due_amount: 60000,
      utr_number: "",
      phone: "9000000003",
      verification_status: "Pending",
      uploaded_at: "",
      image_data_url: ""
    }
  ];

  function isStaticOnlyHost() {
    const proto = window.location.protocol;
    const host = window.location.hostname.toLowerCase();
    return proto === "file:" || host.endsWith("github.io");
  }

  function loadAll() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (Array.isArray(parsed) && parsed.length > 0) return parsed;
      }
    } catch {
      // Ignore parse errors and re-seed
    }
    const copy = JSON.parse(JSON.stringify(DEFAULT_STUDENTS));
    saveAll(copy);
    return copy;
  }

  function saveAll(rows) {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(rows));
    } catch {
      // If quota exceeded due to large image DataURL, strip image_data_url and retry
      const trimmed = rows.map((r) => ({ ...r, image_data_url: "" }));
      localStorage.setItem(STORAGE_KEY, JSON.stringify(trimmed));
    }
  }

  function formatNow() {
    const d = new Date();
    const pad = (n) => String(n).padStart(2, "0");
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
  }

  function getStudent(regNumber) {
    const reg = String(regNumber || "").trim();
    return loadAll().find((s) => s.reg_number.toLowerCase() === reg.toLowerCase()) || null;
  }

  function upsertSubmission(payload) {
    const rows = loadAll();
    const reg = String(payload.reg_number || "").trim();
    const paid = Math.max(0, Number(payload.PaidAmount) || 0);
    const total = Math.max(0, Number(payload.amount) || 0);
    const due = Math.max(0, total - paid);
    const now = formatNow();
    const idx = rows.findIndex((s) => s.reg_number.toLowerCase() === reg.toLowerCase());

    const record = {
      reg_number: reg,
      name: payload.name || (idx >= 0 ? rows[idx].name : ""),
      branch: payload.branch || (idx >= 0 ? rows[idx].branch : ""),
      semester: payload.semester || (idx >= 0 ? rows[idx].semester : ""),
      student_type: payload.student_type || (idx >= 0 ? rows[idx].student_type : "Day Scholar"),
      fee_type: payload.fee_type || (idx >= 0 ? rows[idx].fee_type : "Tuition fee"),
      phone: payload.phone || (idx >= 0 ? rows[idx].phone : ""),
      amount: total || (idx >= 0 ? Number(rows[idx].amount) : 0),
      PaidAmount: paid,
      due_amount: due,
      utr_number: String(payload.utr_number || "").trim(),
      verification_status: "Submitted",
      uploaded_at: now,
      image_data_url: payload.image_data_url || (idx >= 0 ? rows[idx].image_data_url : "")
    };

    record.due_amount = Math.max(0, record.amount - record.PaidAmount);

    if (idx >= 0) {
      rows[idx] = record;
    } else {
      rows.push(record);
    }
    saveAll(rows);
    return record;
  }

  function updateStudentAdmin(regNumber, utrNumber, totalAmount, paidAmount) {
    const rows = loadAll();
    const idx = rows.findIndex((s) => s.reg_number.toLowerCase() === String(regNumber).toLowerCase());
    if (idx < 0) return null;
    const amt = Math.max(0, Number(totalAmount) || 0);
    const paid = Math.max(0, Number(paidAmount) || 0);
    const due = Math.max(0, amt - paid);
    const utr = String(utrNumber || "").trim();
    const status = utr ? "Verified" : paid > 0 ? "Submitted" : "Pending";

    rows[idx] = {
      ...rows[idx],
      amount: amt,
      PaidAmount: paid,
      due_amount: due,
      utr_number: utr,
      verification_status: status
    };
    saveAll(rows);
    return rows[idx];
  }

  function resetDemoData() {
    const copy = JSON.parse(JSON.stringify(DEFAULT_STUDENTS));
    saveAll(copy);
    return copy;
  }

  function login(username, password) {
    const u = String(username || "").trim();
    const p = String(password || "");
    if ((u === "admin" || u === "demo") && p === "admin123") {
      sessionStorage.setItem(SESSION_KEY, u);
      return true;
    }
    return false;
  }

  function currentUser() {
    return sessionStorage.getItem(SESSION_KEY);
  }

  function logout() {
    sessionStorage.removeItem(SESSION_KEY);
  }

  global.SFMS = {
    isStaticOnlyHost,
    getStudents: loadAll,
    getStudent,
    upsertSubmission,
    updateStudentAdmin,
    resetDemoData,
    login,
    currentUser,
    logout
  };
})(window);
