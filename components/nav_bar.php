 <!-- Nav bar start -->

 <nav class="nav-bar">
     <div class="container nav-bar">
         <a class="logo-brand" href="index.php">
             <span class="brand-mark">ev</span>
             <span class="brand-text">
                 <strong>green EV</strong>
                 <small>Express & Rental</small>
             </span>
         </a>

         <button class="nav-toggle" type="button" data-nav-toggle aria-controls="site-nav" aria-expanded="false">Menu</button>
         <div id="site-nav" class="menu" data-nav>
             <a class="menu_link <?php is_active('index.php'); ?>" href="index.php">Home</a>
             <a class="menu_link <?php is_active('routes.php'); ?>" href="routes.php">Routes</a>
             <a class="menu_link <?php is_active('vehicles.php'); ?>" href="vehicles.php">Vehicles</a>
             <a class="menu_link <?php is_active('booking.php'); ?>" href="booking.php">Shared Seat</a>
             <a class="menu_link <?php is_active('rental.php'); ?>" href="rental.php">Private Rental</a>
             <a class="menu_link menu_admin" href="admin/login.php">Login</a>
         </div>
     </div>
 </nav>

 <!-- Nav bar end -->
