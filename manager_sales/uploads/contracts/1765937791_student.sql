Enter password: *********
Welcome to the MySQL monitor.  Commands end with ; or \g.
Your MySQL connection id is 11
Server version: 8.0.43 MySQL Community Server - GPL

Copyright (c) 2000, 2025, Oracle and/or its affiliates.

Oracle is a registered trademark of Oracle Corporation and/or its
affiliates. Other names may be trademarks of their respective
owners.

Type 'help;' or '\h' for help. Type '\c' to clear the current input statement.

mysql> use apiza;
Database changed
mysql> DROP TABLE IF EXISTS student;
Query OK, 0 rows affected (0.02 sec)

mysql> CREATE TABLE student(
    -> student_id INT PRIMARY KEY AUTO_INCREMENT,
    -> full_name VARCHAR(100) NOT NULL
    -> );
Query OK, 0 rows affected (0.03 sec)

mysql> INSERT INTO student(full_name)
    -> VALUES('Apiza Bahap kyzy'),
    -> ('Nurbek Asanov');
Query OK, 2 rows affected (0.02 sec)
Records: 2  Duplicates: 0  Warnings: 0

mysql> SELECT *FROM student;
+------------+------------------+
| student_id | full_name        |
+------------+------------------+
|          1 | Apiza Bahap kyzy |
|          2 | Nurbek Asanov    |
+------------+------------------+
2 rows in set (0.01 sec)

mysql> ALTER TABLE student
    -> ADD COLUMN birth_date DATE,
    -> ADD COLUMN email  VARCHAR(100) NOT NULL;
Query OK, 0 rows affected (0.03 sec)
Records: 0  Duplicates: 0  Warnings: 0

mysql> INSERT INTO student(full_name,birth_date,email)
    -> VALUES ('Apiza Bahap kyzy', '2004-09-26', 'bahapkyzyapiza9@gmail.com'),
    ->  ('Nurbek Asanov','2003-08-12','nurbec12@gmail.com');
Query OK, 2 rows affected (0.01 sec)
Records: 2  Duplicates: 0  Warnings: 0

mysql> SELECT *FROM student;
+------------+------------------+------------+---------------------------+
| student_id | full_name        | birth_date | email                     |
+------------+------------------+------------+---------------------------+
|          1 | Apiza Bahap kyzy | NULL       |                           |
|          2 | Nurbek Asanov    | NULL       |                           |
|          3 | Apiza Bahap kyzy | 2004-09-26 | bahapkyzyapiza9@gmail.com |
|          4 | Nurbek Asanov    | 2003-08-12 | nurbec12@gmail.com        |
+------------+------------------+------------+---------------------------+
4 rows in set (0.00 sec)
