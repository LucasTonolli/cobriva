SELECT 'CREATE DATABASE cobriva_test'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'cobriva_test')\gexec
