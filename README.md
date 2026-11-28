# Student Fee Management System with UTR Image Extraction

##  Project Overview

The Student Fee Management System is a web-based application developed to simplify student fee management and payment verification. It allows users to manage student fee records, upload payment transaction screenshots, and extract transaction details using Optical Character Recognition (OCR).

The application combines PHP, MySQL, and Python-based OCR processing to reduce manual data entry and improve the efficiency of payment verification.

##  Objectives

- Automate student fee management and payment tracking.
- Extract UTR numbers and payment details from uploaded transaction screenshots.
- Reduce manual verification effort and data entry errors.
- Maintain student fee records in a centralized database.
- Provide an efficient platform for monitoring payment information.

##  Features

- User authentication and login.
- Student fee record management.
- Payment screenshot uploading.
- OCR-based transaction detail extraction.
- UTR number identification.
- Payment amount extraction.
- Payment verification.
- MySQL database integration.
- Fee status tracking and management.
- Dashboard for viewing payment information.

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| HTML | Web page structure |
| CSS | Styling and user interface |
| JavaScript | Frontend functionality |
| PHP | Backend development |
| Python | OCR processing |
| Tesseract OCR | Text extraction from payment images |
| MySQL | Database management |
| XAMPP | Local server environment |

##  Project Workflow

1. The user logs into the application.
2. Student fee information is managed through the system.
3. The user uploads a payment screenshot.
4. OCR processing extracts relevant transaction details.
5. The UTR number and payment amount are identified.
6. Extracted details are used for payment verification.
7. Student and transaction records are stored in MySQL.
8. Payment information can be viewed and managed through the application.

---

# 🚀 How to Download and Run the Project

Follow these instructions to run the project on your local computer.

## Step 1: Download the Project

### Option 1: Clone using Git

Install Git on your computer if it is not already installed.

Open Command Prompt or Terminal and execute:

```bash
git clone https://github.com/Bhuvana440/utr-image-extraction.git
```

Navigate into the project folder:

```bash
cd utr-image-extraction
```

### Option 2: Download ZIP from GitHub

1. Open the repository:

   https://github.com/Bhuvana440/utr-image-extraction

2. Click the **Code** button.
3. Select **Download ZIP**.
4. Extract the downloaded ZIP file.

---

## Step 2: Install Prerequisites

Install the following software before running the application:

- XAMPP
- Python
- MySQL (included with XAMPP)
- Tesseract OCR

### Install XAMPP

Download XAMPP from:

https://www.apachefriends.org/

Install XAMPP and ensure Apache and MySQL are available.

### Install Python

Download Python from:

https://www.python.org/downloads/

During installation, enable:

**Add Python to PATH**

Verify installation:

```bash
python --version
```

### Install Tesseract OCR

Install Tesseract OCR for image text extraction.

After installation, ensure the Tesseract executable is accessible from your system PATH or configured correctly in the OCR script.

---

## Step 3: Move the Project into XAMPP

Locate your XAMPP installation directory.

Move or copy the extracted project folder into:

```text
C:\xampp\htdocs\
```

The project folder should be located at:

```text
C:\xampp\htdocs\utr-image-extraction\
```

---

## Step 4: Start Apache and MySQL

1. Open the **XAMPP Control Panel**.
2. Start **Apache**.
3. Start **MySQL**.

Both services should display as running.

---

## Step 5: Configure the MySQL Database

1. Open your browser.
2. Navigate to:

   http://localhost/phpmyadmin

3. Create a database named:

```sql
image_upload_db
```

4. If the repository contains an SQL database file, import it using the **Import** tab in phpMyAdmin.
5. If no SQL file is provided, create the required database tables according to the project database structure.

The project uses MySQL to store student information, payment details, UTR information, and uploaded payment records.

---

## Step 6: Configure Database Connection

Locate the PHP database connection/configuration file in the project.

Update the database credentials according to your local MySQL setup.

Typical XAMPP configuration:

```php
$host = "localhost";
$username = "root";
$password = "";
$database = "image_upload_db";
```

Make sure the database name and credentials match your local configuration.

---

## Step 7: Configure Python OCR

The project uses Python and Tesseract OCR for extracting text from uploaded payment screenshots.

If a Python requirements file is available in the repository, install the dependencies using:

```bash
pip install -r requirements.txt
```

If the project uses individual Python libraries, install the required libraries mentioned in the OCR script.

Ensure Python and Tesseract OCR are installed and properly configured.

---

## Step 8: Run the Application

Open your browser and navigate to:

```text
http://localhost/utr-image-extraction/
```

If the project has a specific PHP entry file, open the application through that file.

For example:

```text
http://localhost/utr-image-extraction/index.php
```

The application should now be accessible locally.

---

# 📂 Project Components

The application consists of the following major components:

- Frontend interface
- PHP backend
- MySQL database
- Payment image upload functionality
- Python OCR processing
- UTR extraction
- Payment verification
- Student fee management

---

#  Benefits

- Reduces manual payment verification.
- Improves transaction data extraction.
- Simplifies student fee tracking.
- Centralizes payment records.
- Minimizes manual data entry errors.
- Improves efficiency in fee management.

---

#  Future Enhancements

- Automated SMS notifications.
- Email notifications for payment updates.
- Improved OCR accuracy using image preprocessing.
- Online payment gateway integration.
- Advanced fee collection analytics.
- Export reports to Excel and PDF.
- Role-based access control.

---

#  Author

**Reddy Bhuvana Lakshmi**

B.Tech – Computer Science and Artificial Intelligence

GitHub: https://github.com/Bhuvana440

LinkedIn: https://www.linkedin.com/in/reddy-bhuvana-757abb287/

---

⭐ If you find this project useful, feel free to explore the repository.
