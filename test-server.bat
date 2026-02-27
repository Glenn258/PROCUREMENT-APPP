@echo off
echo Starting PHP Development Server...
echo.
echo Access the application at: http://localhost:8000
echo.
echo Demo Accounts:
echo - Pemohon: pemohon1 / password123
echo - Head Dept: head1 / password123
echo - Procurement: procurement1 / password123
echo - Finance: finance1 / password123
echo.
echo Press Ctrl+C to stop the server
echo.
php -S localhost:8000 -t .
pause
