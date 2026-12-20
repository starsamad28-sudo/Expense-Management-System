# Expense Management System

A simple web-based application built with PHP and MySQL to help users record, view, search, and manage their daily expenses.

## Project Features

- View total expenses, number of expense records, and this month's expenses.
- Add a new expense.
- Edit an existing expense.
- Delete an expense.
- Search expenses by name or description.
- Filter expenses by category.
- View expense details in a records table.

## Technologies Used

- PHP
- MySQL
- HTML
- CSS

## Expense Categories

The application includes these categories:

- Food
- Transport
- Shopping
- Education
- Bills
- Other

## Project Files

| File | Description |
| --- | --- |
| `index.php` | Main application page and PHP functionality |
| `style.css` | Styles and layout of the website |
| `database.sql` | SQL file for creating the database table |
| `README.txt` | Project information and setup instructions |

## Requirements

To run this project on a local computer, install:

- XAMPP
- Apache server
- MySQL
- A web browser

## Installation and Setup

1. Install and open XAMPP.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Copy the project folder into the `htdocs` folder inside your XAMPP installation.
4. Open phpMyAdmin in your browser: `http://localhost/phpmyadmin`
5. Create a database named `expense_db`.
6. Import the `database.sql` file into the `expense_db` database.
7. Open the project in your browser using: `http://localhost/Expense-Management-System/`

If your project folder has a different name, replace `Expense-Management-System` in the address with your actual folder name.

## Database Information

- Database name: `expense_db`
- Table name: `expenses`

The expenses table stores the expense ID, title, category, amount, expense date, and description.

## Live Website

https://expenssmanagmentsystem.nfy.fyi/

## Team Information

Add your group details before submitting:

- Group members: [Add names here]
- Course / Section: [Add course and section]
- Instructor: [Add instructor name]

## Notes

- Do not upload real passwords, private database credentials, or other secret information to a public repository.
- The SQL file is included to help team members create the database locally.
- Make sure the database connection settings in the PHP project match your local MySQL setup.
