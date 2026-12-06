<head>
    <meta charset="utf-8">
    <title>Dark Modern Dashboard</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.3.0/css/all.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="lib/tempusdominus/css/tempusdominus-bootstrap-4.min.css" rel="stylesheet" />

    <link href="css/bootstrap.min.css" rel="stylesheet">

    <link href="css/style.css" rel="stylesheet">

    <style>
        :root {
   
            --dark-primary-bg: #1a2035; 
            --dark-secondary-bg: #2b3040;
            --dark-tertiary-bg: #3c4257; 
            --dark-border-color: rgba(255, 255, 255, 0.08); 
            --dark-text-light: #e0e6ed; 
            --dark-text-muted: #8892b0; 

            
            --accent-ornage:  #fd7e14; 
            --accent-green: #1cc88a; 
            --accent-red: #e74a3b; 
            --accent-orange: #fd7e14; 
            --accent-purple: #6f42c1;

            
            --dark-shadow: rgba(0, 0, 0, 0.2); 
        }

        body {
            font-family: 'Poppins', sans-serif; 
            color: var(--dark-text-light); 
            background-color: var(--dark-primary-bg) !important; 
            line-height: 1.6;
        }

        .text-primary {
            color: var(--accent-blue) !important; 
        }

        .bg-light, .bg-white {
            background-color: var(--dark-secondary-bg) !important; 
            border: 1px solid var(--dark-border-color); 
            box-shadow: 0 4px 8px var(--dark-shadow); 
            border-radius: 0.75rem; 
        }

       
        .navbar-light {
            background-color: var(--dark-secondary-bg) !important; 
            border-bottom: 1px solid var(--dark-border-color); 
            box-shadow: 0 2px 5px var(--dark-shadow); 
        }
        .navbar-light .navbar-brand h2,
        .navbar-light .navbar-nav .nav-link,
        .navbar-light .sidebar-toggler {
            color: var(--dark-text-light) !important; 
        }
        .navbar-light .navbar-nav .nav-link:hover {
            color: var(--accent-orange) !important; 
        }
        .navbar .form-control { 
            background-color: var(--dark-tertiary-bg); 
            border: 1px solid var(--dark-border-color);
            color: var(--dark-text-light);
            border-radius: 0.5rem;
            padding: 0.6rem 1rem;
        }
        .navbar .form-control::placeholder {
            color: var(--dark-text-muted); 
        }


        /* Sidebar */
        .sidebar {
            background-color: var(--dark-secondary-bg) !important; 
            border-right: 1px solid var(--dark-border-color); 
            box-shadow: 2px 0 5px var(--dark-shadow); 
        }
        .sidebar .navbar .navbar-brand h3 {
            color: var(--accent-orange) !important; 
            font-weight: 700;
        }
        .sidebar .navbar .navbar-nav .nav-link {
            color: var(--dark-text-light) !important; 
            padding: 0.8rem 1.5rem;
            margin-bottom: 0.4rem;
            border-radius: 0.5rem; 
            transition: all 0.2s ease-in-out;
            font-weight: 500;
        }
        .sidebar .navbar .navbar-nav .nav-link:hover {
            background-color: var(--dark-tertiary-bg) !important; 
            color: var(--accent-orange) !important; 
        }
        .sidebar .navbar .navbar-nav .nav-link.active {
            color: var(--accent-orange) !important; 
            background: var(--dark-tertiary-bg) !important; 
            font-weight: 600;
            box-shadow: inset 4px 0 0 var(--accent-blue); 
        }
        .sidebar .d-flex.align-items-center.ms-4.mb-4 h6,
        .sidebar .d-flex.align-items-center.ms-4.mb-4 span {
            color: var(--dark-text-light); 
        }


       
        .btn-primary {
            background-color: var(--accent-blue) !important; 
            border-color: var(--accent-blue) !important;
            color: white !important;
            border-radius: 0.5rem; 
            padding: 0.75rem 1.5rem;
            transition: all 0.3s ease-in-out;
        }
        .btn-primary:hover {
            background-color: var(--accent-orange) !important; 
            border-color: var(--accent-orange) !important; 
            box-shadow: 0 4px 10px rgba(253, 126, 20, 0.3); 
        }

        .btn-danger {
            background-color: var(--accent-red) !important; 
            border-color: var(--accent-red) !important;
            color: white !important;
            border-radius: 0.5rem;
            padding: 0.75rem 1.5rem;
            transition: all 0.3s ease-in-out;
        }
        .btn-danger:hover {
            background-color: #c43a2f !important; 
            border-color: #c43a2f !important;
            box-shadow: 0 4px 10px rgba(231, 74, 59, 0.3);
        }
       
        button[name="update_role"] {
            background-color: var(--accent-green) !important; 
            border-color: var(--accent-green) !important;
            color: white !important;
            border-radius: 0.5rem;
            padding: 0.5rem 1rem; 
            transition: all 0.3s ease-in-out;
        }
        button[name="update_role"]:hover {
            background-color: var(--accent-orange) !important; 
            border-color: var(--accent-orange) !important; 
            box-shadow: 0 2px 5px rgba(253, 126, 20, 0.3); 
        }


     
        .bg-light.rounded.d-flex, .bg-light.text-center.rounded {
            background-color: var(--dark-secondary-bg) !important; 
            border: 1px solid var(--dark-border-color); 
            box-shadow: 0 4px 12px var(--dark-shadow); 
            border-radius: 0.75rem !important;
            padding: 1.5rem !important; 
        }
        .bg-light.rounded h6 {
            color: var(--dark-text-light) !important; 
            font-weight: 600;
        }
        .bg-light.rounded p {
            color: var(--dark-text-muted) !important; 
        }
        .bg-light.rounded.h-100.p-4.text-center[style] { 
            border: 1px solid var(--dark-border-color) !important; 
            background-color: var(--dark-secondary-bg) !important; 
            box-shadow: 0 4px 12px var(--dark-shadow); 
        }
        .bg-light.rounded.h-100.p-4.text-center h2 { 
            color: var(--dark-text-light) !important; 
            font-weight: 700 !important;
        }


        .table {
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 0.75rem; 
            overflow: hidden; 
            border: 1px solid var(--dark-border-color); 
            color: var(--dark-text-light); 
        }
        .table thead th {
            background-color: var(--dark-tertiary-bg) !important; 
            color: var(--dark-text-light) !important; 
            font-weight: 600;
            border-bottom: 1px solid var(--dark-border-color); 
            padding: 1rem 1.25rem;
            text-transform: uppercase;
            font-size: 0.85em;
        }
        .table tbody tr {
            transition: background-color 0.2s ease-in-out;
        }
        .table tbody tr:nth-of-type(even) { 
            background-color: var(--dark-primary-bg) !important; 
        }
        .table tbody tr:hover {
            background-color: var(--dark-tertiary-bg) !important; /* Keep original hover background */
            color: var(--accent-orange) !important; 
        }
        .table td {
            vertical-align: middle;
            border-top: 1px solid var(--dark-border-color); 
            padding: 0.9rem 1.25rem;
            color: var(--dark-text-light); 
        }
        .table.table-bordered.mt-4.text-center[style] { 
            border-color: var(--dark-border-color) !important;
        }
        .table.table-bordered.mt-4.text-center thead[style] { 
            background-color: var(--dark-tertiary-bg) !important; 
            color: var(--dark-text-light) !important;
        }

        .form-control, .form-select {
            background-color: var(--dark-primary-bg); 
            border: 1px solid var(--dark-border-color); 
            border-radius: 0.5rem;
            padding: 0.8rem 1.25rem;
            color: var(--dark-text-light); 
            transition: all 0.2s ease-in-out;
        }
        .form-control::placeholder {
            color: var(--dark-text-muted); 
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--accent-blue); 
            box-shadow: 0 0 0 0.25rem rgba(78, 115, 223, 0.25); 
            background-color: var(--dark-secondary-bg); 
        }
        .form-select[name="role"] { 
            background-color: var(--dark-tertiary-bg) !important; 
            border-color: var(--dark-border-color) !important;
            color: var(--dark-text-light) !important;
        }

   
        .back-to-top {
            background-color: var(--accent-blue) !important; 
            color: white !important;
            border-radius: 50% !important;
            box-shadow: 0 4px 8px var(--dark-shadow);
            transition: all 0.3s ease-in-out;
        }
        .back-to-top:hover {
            background-color: var(--accent-orange) !important; 
            transform: translateY(-3px); 
        }

        .dropdown-menu {
            background-color: var(--dark-secondary-bg) !important; 
            border: 1px solid var(--dark-border-color) !important;
            box-shadow: 0 6px 15px var(--dark-shadow);
            border-radius: 0.75rem !important;
        }
        .dropdown-item {
            color: var(--dark-text-light) !important; 
            padding: 0.75rem 1rem;
            transition: background-color 0.2s ease-in-out;
        }
        .dropdown-item:hover {
            background-color: var(--dark-tertiary-bg) !important; 
            color: var(--accent-orange) !important; 
        }
        .dropdown-divider {
            border-color: var(--dark-border-color); 
        }
        .dropdown-item small { 
            color: var(--dark-text-muted) !important; 
        }
        .dropdown-menu .d-flex .text-primary { 
             color: var(--accent-blue) !important; 
        }

    
        .alert {
            background-color: var(--dark-secondary-bg) !important; 
            color: var(--dark-text-light) !important; 
            border: 1px solid var(--dark-border-color);
            border-radius: 0.5rem;
        }
        .alert-success {
            background-color: var(--accent-green) !important; 
            color: white !important;
            border-color: var(--accent-green) !important;
        }
        .alert-danger {
            background-color: var(--accent-red) !important;
            color: white !important;
            border-color: var(--accent-red) !important;
        }
        .alert-info {
            background-color: var(--accent-blue) !important; 
            color: white !important;
            border-color: var(--accent-blue) !important;
        }

        
        .btn[style="background-color: orange; color: white;"] { 
            
        }
        .btn[style="background-color: orange; color: white;"]:hover {
            background-color: #e65c00 !important; 
        }

        .btn[style="background-color: darkorange; color: white;"] { 
            
        }
        .btn[style="background-color: darkorange; color: white;"]:hover {
            background-color: #cc4d00 !important; 
        }


        .text-primary i {
            color: var(--accent-blue) !important; 
        }
        .fa-3x { 
            color: var(--accent-blue) !important; 
        }
        .bi-arrow-up { 
            color: white !important;
        }
    </style>
</head>