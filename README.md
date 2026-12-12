# SmartBudget – Personal Expense and Budget Tracker

## Project Overview

SmartBudget is a web-based application that helps users manage their income, expenses and monthly budgets. It provides financial summaries, spending charts and budget analysis to help users understand their spending habits.

## Developer

- Name: Amit Neupane
- University: Algoma University
- ID: 239460660

## Features

- User registration and login
- Add, edit and delete transactions
- Income and expense tracking
- Transaction history and filters
- Monthly budget management
- Financial dashboard
- Spending by category
- Average monthly spending
- Actual spending versus budget analysis
- Out-of-control spending detection
- Secure password hashing and session management

## Technologies Used

- HTML
- CSS
- JavaScript
- PHP
- MySQL
- MAMP
- phpMyAdmin

## Installation Instructions

1. Install MAMP.
2. Download or clone the project.
3. Place the smartbudget folder inside the MAMP htdocs folder.
4. Start the MAMP servers.
5. Open phpMyAdmin.
6. Create a database named smartbudget_db.
7. Import the smartbudget.sql file.
8. Check the database connection settings in db.php.
9. Open http://localhost:8888/smartbudget/ in your browser.
10. Register a new account and start using SmartBudget.

## Security

The application uses password hashing, PDO prepared statements, session-based authentication and input validation to protect user information.

## Testing

The application was manually tested using 40 test cases covering authentication, transactions, budgets, analytics, security and user interface functionality. All 40 test cases passed during manual testing.

## Conclusion

SmartBudget provides a simple way to manage personal finances, monitor spending and make better budgeting decisions.
