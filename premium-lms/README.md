# ✦ ASPIRE VISIONS — PREMIUM LMS
## Complete Learning Management System

---

## QUICK SETUP (3 Steps)

### Step 1 — Copy to XAMPP
Place the entire `premium-lms` folder into:
```
C:\xampp\htdocs\premium-lms\
```

### Step 2 — Run Setup
Start Apache + MySQL in XAMPP Control Panel, then visit:
```
http://localhost/premium-lms/setup.php
```
This will:
- Create the `premium_lms` database automatically
- Create all tables
- Set up the admin account with correct password hash
- Verify your installation

### Step 3 — Launch
After setup completes, visit:
```
http://localhost/premium-lms/
```

---

## CREDENTIALS

| Role    | Email                        | Password    |
|---------|------------------------------|-------------|
| Admin   | udahemukaamiel@gmail.com     | Amiel@7777  |
| Trainer | Register via signup code     | Your choice |
| Student | Register on signup page      | Your choice |

---

## GMAIL EMAIL SETUP (Already Configured)

The system is pre-configured with:
- **Gmail:** aspirevisionstrainingcenter@gmail.com
- **App Password:** otra hpnr hstj axqb

To change these settings, edit: `includes/config.php`

**IMPORTANT:** Gmail App Password requires 2FA to be enabled on the Gmail account.

---

## TRAINER ONBOARDING WORKFLOW

1. Log in as **Admin** → Go to **Trainer Codes** → Generate a code
2. Copy the code and send it to your trainer
3. Trainer visits **Register as Trainer** page
4. Trainer enters the code + selects their course
5. Trainer verifies email → logs in to Trainer Portal

---

## PORTAL URLS

| Portal   | URL                                              |
|----------|--------------------------------------------------|
| Home     | http://localhost/premium-lms/                    |
| Login    | http://localhost/premium-lms/auth/login.php      |
| Student  | http://localhost/premium-lms/student/dashboard.php |
| Trainer  | http://localhost/premium-lms/trainer/dashboard.php |
| Admin    | http://localhost/premium-lms/admin/dashboard.php   |

---

## FOLDER STRUCTURE

```
premium-lms/
├── index.php              ← Landing page
├── setup.php              ← Run once to install
├── database.sql           ← DB schema
├── README.md              ← This file
│
├── auth/
│   ├── login.php          ← Universal login (all roles)
│   ├── register_student.php
│   ├── register_trainer.php
│   ├── verify.php         ← Email verification
│   └── logout.php
│
├── student/
│   ├── dashboard.php      ← Student home
│   ├── courses.php        ← Sequential learning
│   ├── assignments.php    ← Submit assignments
│   ├── exams.php          ← Timed exam simulations
│   ├── library.php        ← Digital library
│   ├── meetings.php       ← Live sessions
│   ├── messages.php       ← Real-time messaging
│   ├── notifications.php
│   ├── profile.php
│   ├── header.php
│   └── footer.php
│
├── trainer/
│   ├── dashboard.php      ← Trainer home
│   ├── students.php       ← Student list + Excel export
│   ├── content.php        ← Chapters + lessons + quizzes
│   ├── assignments.php    ← Create + grade assignments
│   ├── exams.php          ← Create + manage exams
│   ├── library.php        ← Upload books
│   ├── meetings.php       ← Schedule sessions
│   ├── messages.php       ← Message students
│   ├── notifications.php
│   ├── header.php
│   └── footer.php
│
├── admin/
│   ├── dashboard.php      ← Platform overview
│   ├── trainers.php       ← Manage trainers
│   ├── students.php       ← Manage students
│   ├── courses.php        ← Manage courses
│   ├── codes.php          ← Generate trainer codes
│   ├── header.php
│   └── footer.php
│
├── api/
│   ├── stats.php          ← Homepage stats
│   ├── submit_exam.php    ← Exam submission handler
│   └── poll_messages.php  ← Real-time message polling
│
├── includes/
│   ├── config.php         ← DB + SMTP config
│   └── mailer.php         ← Email sending functions
│
├── vendor/
│   └── phpmailer/src/     ← PHPMailer library
│       ├── PHPMailer.php
│       ├── SMTP.php
│       └── Exception.php
│
└── uploads/
    ├── books/             ← Library book files
    ├── assignments/       ← Assignment files
    └── thumbnails/        ← Book cover images
```

---

## KEY FEATURES

### Student Portal
- ✅ Sequential chapter/subchapter learning (locked until completed)
- ✅ End-of-lesson quizzes (60% minimum to proceed)
- ✅ Timed exam simulations with PDF results
- ✅ Assignment submission with file upload
- ✅ Digital library access
- ✅ Live meeting links + past recordings
- ✅ Real-time messaging with trainer
- ✅ Progress tracking dashboard

### Trainer Portal
- ✅ Create chapters, lessons, quizzes
- ✅ Publish/unpublish content control
- ✅ Student progress monitoring
- ✅ Assignment creation + grading with feedback
- ✅ Exam creation + result viewing
- ✅ Student list with Excel export
- ✅ Schedule live meetings
- ✅ Upload library books with thumbnails
- ✅ Real-time messaging with students
- ✅ Notifications on student submissions

### Admin Panel
- ✅ Full platform statistics
- ✅ Enrollment per course breakdown
- ✅ Trainer management (view + remove)
- ✅ Student management (view + remove)
- ✅ Course management (add + remove)
- ✅ Trainer signup code generator
- ✅ One-click code copy

---

## SECURITY NOTES

1. **Delete setup.php** after installation
2. Change admin password from Admin panel after first login
3. Keep `includes/config.php` private (not publicly accessible)
4. Ensure `uploads/` directory permissions are set to 755

---

## TROUBLESHOOTING

**Emails not sending?**
- Ensure Gmail 2FA is enabled
- App Password must be 16 chars with spaces (e.g., `otra hpnr hstj axqb`)
- Check PHP `allow_url_fopen` is enabled in php.ini

**Database error?**
- Make sure MySQL is running in XAMPP
- Run `setup.php` again
- Check that `root` user has no password (default XAMPP)

**Uploads not working?**
- Right-click `uploads/` folder → Properties → Uncheck Read-only
- Or run: `chmod -R 755 uploads/`

---

## TECHNOLOGY STACK

| Layer    | Technology                        |
|----------|-----------------------------------|
| Frontend | HTML5, CSS3, Vanilla JS           |
| Backend  | PHP 7.4+                          |
| Database | MySQL 5.7+ / MariaDB              |
| Email    | PHPMailer + Gmail SMTP            |
| Server   | Apache (XAMPP)                    |
| Fonts    | Google Fonts (Cormorant + Montserrat) |
| Design   | Corporate Premium — Navy + Gold   |

---

© 2024 Aspire Visions Training Center
aspirevisionstrainingcenter@gmail.com
