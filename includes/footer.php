        <!-- Page specific content ends here -->
    </div><!-- End of container-fluid -->

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4 mb-md-0">
                    <h5 class="text-success">LaporMasyarakat</h5>
                    <p>Platform pengaduan masyarakat untuk kemajuan bersama dan pelayanan publik yang lebih baik.</p>
                    <div class="social-links">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook-f fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-youtube fa-lg"></i></a>
                    </div>
                </div>
                
                <div class="col-md-2 mb-4 mb-md-0">
                    <h6 class="text-success">Menu</h6>
                    <ul class="list-unstyled">
                        <li><a href="../index.php" class="text-white text-decoration-none">Beranda</a></li>
                        <li><a href="../index.php#cara-lapor" class="text-white text-decoration-none">Cara Melapor</a></li>
                        <li><a href="../index.php#instansi" class="text-white text-decoration-none">Instansi</a></li>
                        <li><a href="../index.php#tentang" class="text-white text-decoration-none">Tentang</a></li>
                    </ul>
                </div>
                
                <div class="col-md-3 mb-4 mb-md-0">
                    <h6 class="text-success">Link Terkait</h6>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-white text-decoration-none">Kebijakan Privasi</a></li>
                        <li><a href="#" class="text-white text-decoration-none">Syarat dan Ketentuan</a></li>
                        <li><a href="#" class="text-white text-decoration-none">FAQ</a></li>
                        <li><a href="#" class="text-white text-decoration-none">Bantuan</a></li>
                    </ul>
                </div>
                
                <div class="col-md-3">
                    <h6 class="text-success">Kontak</h6>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-map-marker-alt me-2"></i> Jl. Contoh No. 123, Kota</li>
                        <li><i class="fas fa-phone me-2"></i> (021) 123-4567</li>
                        <li><i class="fas fa-envelope me-2"></i> info@lapormasyarakat.com</li>
                        <li><i class="fas fa-clock me-2"></i> Senin - Jumat, 08:00 - 17:00</li>
                    </ul>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0">&copy; 2023 LaporMasyarakat. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">Developed by <a href="#" class="text-success text-decoration-none">Dinas Komunikasi dan Informatika</a></p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <button id="backToTop" class="btn btn-primary rounded-circle position-fixed" style="bottom: 20px; right: 20px; display: none;">
        <i class="fas fa-arrow-up"></i>
    </button>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery (optional, untuk beberapa fungsi) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Custom JS -->
    <script src="../js/script.js"></script>
    
    <!-- Additional JS per page -->
    <?php if (isset($page_js)): ?>
        <script><?php echo $page_js; ?></script>
    <?php endif; ?>
    
    <!-- Additional JS files per page -->
    <?php if (isset($js_files)): ?>
        <?php foreach ($js_files as $js_file): ?>
            <script src="<?php echo $js_file; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>