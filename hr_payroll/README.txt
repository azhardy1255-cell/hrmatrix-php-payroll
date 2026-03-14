==============================================
  HRMatrix v1.0 — COMPLETE SETUP
==============================================

STEP 1: Extract to C:\xampp\htdocs\hr_payroll\
STEP 2: phpMyAdmin → Import hrmatrix.sql
STEP 3: Visit http://localhost/hr_payroll/fix_passwords.php
        (THEN DELETE fix_passwords.php)
STEP 4: Login at http://localhost/hr_payroll/

LOGIN CREDENTIALS:
  🛡️  Admin    → admin@hrmatrix.com  / Admin@123
  👔  HR       → hr@hrmatrix.com     / Hr@123
  👤  Employee → emp@hrmatrix.com    / Emp@123

=== MODULES (ALL COMPLETE) ===

ADMIN (admin@hrmatrix.com):
  ✅ Dashboard      — Stats, charts, announcements
  ✅ Employees      — Add / View / Edit / Delete
  ✅ Departments    — Add / Delete
  ✅ Payroll        — Generate, Approve, Mark Paid
  ✅ Payslips       — View & Print any employee slip
  ✅ Attendance     — Filter by employee/month
  ✅ Leave Mgmt     — Approve / Reject with modal
  ✅ Reports        — Charts + payroll/attendance/leave summary
  ✅ AI Chatbot     — Claude API (demo mode without key)
  ✅ AI Analytics   — HR charts & insights
  ✅ ID Card Gen    — Print ID cards for any employee

HR (hr@hrmatrix.com):
  ✅ Dashboard
  ✅ Photo Attendance (webcam check-in/out)
  ✅ My Attendance history
  ✅ My Payslips (view + print)
  ✅ Apply Leave
  ✅ My Profile

EMPLOYEE (emp@hrmatrix.com):
  ✅ Dashboard
  ✅ Photo Attendance (webcam check-in/out)
  ✅ My Attendance history
  ✅ My Payslips (view + print)
  ✅ Apply Leave
  ✅ My Profile

=== AI CHATBOT SETUP ===
To enable real Claude AI:
1. Get API key from console.anthropic.com
2. Open includes/config.php
3. Set: define('CLAUDE_API_KEY', 'sk-ant-...');
Without key: Demo mode works with basic HR responses.

==============================================
