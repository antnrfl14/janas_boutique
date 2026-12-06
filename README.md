## How to Run This Project (XAMPP)
1. Download or clone this repository.
2. Move the folder to `C:\xampp\htdocs\` and rename it to `janas_boutique`.
3. Open XAMPP and start **Apache** and **MySQL**.
4. Go to `http://localhost/phpmyadmin`.
5. Create a new database named `janas_boutique_db`.
6. Click the **Import** tab, choose the `IM101_TeamName_Database.sql` file included in this repo, and click **Import**.
7. Open your browser and go to `http://localhost/janas_boutique/`.

## Test Accounts
**Admin Login:**
- Email: admin@janas.com
- Password: admin123

**Customer Login:** (Register a new account on the login page)

## Database Objects Included
- 3 Transactions (Order processing, cancel, restock)
- 3 Stored Procedures 
- 3 Triggers (Negative stock prevention, audit logging, payment validation)
- 3 Functions (Get stock, calculate revenue, count orders)
