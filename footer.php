<footer class="footer">
    <div class="container">
        <div class="footer-section">
            <h3>ChocoDeluxe.lk</h3>
            <p>Your one-stop shop for the best products at unbeatable prices!</p>
            <div class="social-links">
                <a href="#"><i class='bx bxl-facebook-circle'></i></a>
                <a href="#"><i class='bx bxl-twitter'></i></a>
                <a href="#"><i class='bx bxl-instagram-alt'></i></a>
                <a href="#"><i class='bx bxl-tiktok'></i></a>
            </div>
        </div>
        <div class="footer-section">
            <h3>Support</h3>
            <ul>
                <li><a href="#">Products</a></li>
                <li><a href="#">Help & Support</a></li>
                <li><a href="#">Terms of Use</a></li>
                <li><a href="#">Return Policy</a></li>
            </ul>
        </div>
        <div class="footer-section">
            <h3>View Guides</h3>
            <ul>
                <li><a href="#">Features</a></li>
                <li><a href="#">Blog Post</a></li>
                <li><a href="#">Our Branches</a></li>
                <li><a href="#">Careers</a></li>
            </ul>
        </div>
        <div class="footer-section">
            <h3>Contact</h3>
            <p>Piliyandala</p>
            <p>0720675162</p>
            <p>tharujayawardane9@gmail.com</p>  
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <span id="year"></span> ChocoDeluxe.lk. All rights reserved.</p>
    </div>
</footer>

<style>
.footer {
    background:rgb(7, 5, 3);
    color: white;
    padding: 2rem 0 0 0;
    margin-top: 3rem;
}
.footer .container {
    max-width: 1200px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
    padding: 0 1rem;
}
.footer-section h3 {
    color: #FFD700;
    margin-bottom: 1rem;
}
.footer-section ul {
    list-style: none;
    padding: 0;
}
.footer-section ul li {
    margin-bottom: 0.5rem;
}
.footer-section ul li a {
    color: white;
    text-decoration: none;
    transition: color 0.3s;
}
.footer-section ul li a:hover {
    color: #FFD700;
}
.footer-section p {
    margin: 0.5rem 0;
}
.social-links a {
    color: #FFD700;
    font-size: 1.5rem;
    margin-right: 0.5rem;
    transition: color 0.3s;
}
.social-links a:hover {
    color: #fff;
}
.footer-bottom {
    text-align: center;
    padding: 1rem;
    margin-top: 2rem;
    background:rgb(0, 0, 0);
}
.footer-bottom p {
    margin: 0;
}
@media (max-width: 768px) {
    .footer .container {
        grid-template-columns: 1fr;
        text-align: center;
    }
    .footer-section {
        margin-bottom: 1.5rem;
    }
}
</style>
<script>document.getElementById('year').textContent = new Date().getFullYear();</script> 