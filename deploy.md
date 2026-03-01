1.  **Upload Files**:
    - Open the file manager of the server
    - Upload the contents of the `buzz1.0` folder to your `htdocs`.
2.  **Database Setup**:
    - Log in to your hosting cPanel.
    - Create a new MySQL database.
    - Use phpMyAdmin to import `/api/db.sql`.
3.  **Configure Backend**:
    - Edit `/api/config.php` on the server.

// Database configuration
define('DB_HOST', 'sql105.infinityfree.com');<---host name of the database
define('DB_NAME', 'if0_40089016_encarto');<---The name of the database
define('DB_USER', 'if0_40089016');<---the username of the database 
define('DB_PASS', 'qJnjYs1xNYEybxQ');<---the password for the data base

    - Update the database credentials with the ones you just created.
    - Update `JWT_SECRET` and `PAYSTACK_SECRET_KEY` with your production keys.
