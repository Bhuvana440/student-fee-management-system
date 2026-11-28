# Student Fee Management System

A student fee submission and UTR-slip verification application with a browser-only demo mode and an optional PHP + database backend.

## Features
- Student fee submission form
- Registration-number lookup
- UTR number entry and OCR assistance using Tesseract.js
- Fee paid / due balance calculation
- Admin login and fee verification dashboard
- Uploaded payment-slip preview
- Browser demo data stored in localStorage

## Important: GitHub Pages limitations
GitHub Pages is a **static hosting service**. It can run the browser-only demo (`index.html`, `login.html`, `admin.html`, and `app_store.js`), but it cannot execute PHP or connect to the MySQL/SQLite backend.

On GitHub Pages:
- The application uses sample demo records stored in the browser.
- Changes are saved only in that browser's localStorage; they are not shared with other users or devices.
- The demo login is `admin` / `admin123`. This is a client-side demonstration login, **not secure authentication**.
- Do not enter real student names, registration numbers, phone numbers, UTRs, payment slips, or other personal/financial information.
- Do not use this public demo to collect or verify actual fee payments.

## Deploy the demo to GitHub Pages
1. Create a **public** GitHub repository named `student-fee-management-system`.
2. Upload the contents of this project folder (not the outer folder itself) to the repository root.
3. Confirm that `index.html`, `login.html`, `admin.html`, and `app_store.js` are visible at the repository root.
4. Open **Settings → Pages**.
5. Under **Build and deployment**, choose **Deploy from a branch**.
6. Select branch `main` and folder `/(root)`, then click **Save**.
7. After deployment, open `https://YOUR-USERNAME.github.io/student-fee-management-system/`.

## Run the PHP + database version locally
This version requires PHP. For the included Windows setup, install/start XAMPP and run `start_server.bat` from the project folder. The script expects PHP at `C:\xampp\php\php.exe` and starts the PHP development server at `http://127.0.0.1:8080`.

The PHP backend uses the local database configuration in `db.php`. Review and configure the database and administrator credentials before using it. The bundled SQL seed includes a demo admin password and must not be used as-is for a production deployment.

## Before real-world use
Use private hosting with HTTPS, a properly secured server-side authentication system, access controls, validated file uploads, backups, and a protected database. Replace all demo credentials and test data. Have the application security-reviewed before storing real student or payment information.
