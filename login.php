<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My School</title>
  <style>
    * { margin:0; padding:0; box-sizing:border-box; font-family: Arial, sans-serif; }
    body { background: url('mel.png'); background-size: 100%; color: #333; scroll-behavior: smooth; }

    /* Navbar */
    nav {
      position: fixed;
      width: 100%;
      background: #ffda00;
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 1rem 2rem;
      z-index: 100;
      box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    nav .logo a { font-weight: bold; font-size: 1.5rem; color: #333; text-decoration: none; }
    nav .nav-links { display: flex; gap: 1rem; }
    nav .nav-links a {
      text-decoration: none;
      color: #333;
      font-weight: bold;
      padding: 0.5rem 1rem;
      border-radius: 8px;
      transition: background 0.3s, transform 0.3s;
    }
    nav .nav-links a:hover { background: #e6c200; transform: scale(1.05); }

    /* Hero Section */
    header {
      background: url('school-hero.jpg') no-repeat center center/cover;
      height: 90vh;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      text-align: center;
      color: #333;
      padding: 0 1rem;
    }
    header h1, header p {
      opacity: 0;
      transform: translateY(-30px);
      animation: slideIn 1s forwards;
    }
    header p { animation-delay: 0.3s; }
    header h1 { font-size: 3rem; margin-bottom: 1rem; color: #ffda00; text-shadow: 1px 1px 3px #666; }
    header p { font-size: 1.5rem; margin-bottom: 2rem; }
    header .btn {
      background: #ffda00;
      color: #333;
      padding: 1rem 2rem;
      border-radius: 50px;
      font-weight: bold;
      text-decoration: none;
      transition: transform 0.3s, box-shadow 0.3s;
    }
    header .btn:hover {
      background: #e6c200;
      transform: scale(1.05);
      box-shadow: 0 6px 15px rgba(0,0,0,0.3);
    }
    @keyframes slideIn {
      to { opacity: 1; transform: translateY(0); }
    }

    /* Sections */
    section { padding: 5rem 2rem; max-width: 1200px; margin: 0 auto; opacity: 0; transform: translateY(20px); transition: opacity 1s ease-out, transform 1s ease-out; }
    section.visible { opacity: 1; transform: translateY(0); }
    section h2 { text-align: center; margin-bottom: 3rem; color: #fcfcfcff; font-size: 2rem; }
    .about { text-align: center; font-size: 1.1rem; line-height: 1.6; }

    /* Gallery */
    .gallery {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 1.5rem;
    }
    .gallery img {
      width: 100%;
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
      transition: transform 0.3s, box-shadow 0.3s;
      cursor: pointer;
    }
    .gallery img:hover { transform: scale(1.08) rotate(1deg); box-shadow: 0 8px 20px rgba(0,0,0,0.3); }

    /* Footer */
    footer { text-align:center; padding:2rem; background:#ffda00; color:#333; }

    @media(max-width:768px) {
      nav { flex-direction: column; }
      nav .nav-links { flex-direction: column; gap: 0.5rem; margin-top: 0.5rem; }
    }
  </style>
</head>
<body>

<!-- Navbar -->
<nav>
  <div class="logo">
    <a href="#">My School</a>
  </div>
  <div class="nav-links">
    <a href="#about">About</a>
    <a href="#gallery">Gallery</a>
    <a href="information.php">Information</a>
    <a href="teacherlogin.php">Login</a>
  </div>
</nav>

<!-- Hero -->
<header>
  <h1>Welcome to My School</h1>
  <p>Learn, Grow, and Achieve with Us</p>
  <a href="reg.php" class="btn">Register a Student</a>
</header>

<!-- About Section -->
<section id="about" class="fade-in">
  <h2>About Our School</h2>
  <div class="about">
    <p>Our school has been providing quality education for over 20 years. 
    We focus on academic excellence, creativity, and character development. 
    Our mission is to nurture students into responsible, knowledgeable, and skilled citizens.</p>
  </div>
</section>

<!-- Gallery Section -->
<!-- Gallery / Slideshow Section -->
<section id="gallery" class="fade-in">
  <h2>School Gallery</h2>
  <div class="slideshow-container" style="max-width:1200px; margin:0 auto; display:flex; gap:10px; overflow:hidden;">
    <img class="slide" src="school1.jpg" alt="School Image 1">
    <img class="slide" src="school2.jpg" alt="School Image 2">
    <img class="slide" src="school3.jpg" alt="School Image 3">
    <img class="slide" src="school4.jpg" alt="School Image 4">
  </div>
</section>

<style>
.slideshow-container img {
  width: 24%;
  border-radius: 10px;
  transition: transform 0.5s, opacity 0.5s;
}
.slideshow-container img:hover {
  transform: scale(1.05);
}
</style>

<script>
const allImages = [
  "school1.png",
  "school2.jfif",
  "school3.jfif",
  "school4.jfif",
  "school5.jfif",
  "school6.jpg",
  "school7.jpg"
]; // add all your uploaded images here

const slides = document.querySelectorAll(".slide");

function changeSlide() {
  slides.forEach((slide, index) => {
    let randomIndex;
    do {
      randomIndex = Math.floor(Math.random() * allImages.length);
    } while(allImages[randomIndex] === slide.src.split("/").pop()); // avoid duplicate
    slide.src = allImages[randomIndex];
  });
}

// Change one image at a time randomly every 2 seconds
setInterval(() => {
  const randomSlide = slides[Math.floor(Math.random() * slides.length)];
  let newImg;
  do {
    newImg = allImages[Math.floor(Math.random() * allImages.length)];
  } while (newImg === randomSlide.src.split("/").pop());
  randomSlide.src = newImg;
}, 2000);
</script>

<!-- Contact Section -->
<!-- Contact Section -->
<section id="contact" class="fade-in" style="background: linear-gradient(120deg, #fff9e6, #fff2b8); padding:5rem 2rem;">
  <h2>Contact Us</h2>
  <p style="text-align:center; margin-bottom:2rem; font-size:1.2rem; color:#333;">
    Have questions or want to get in touch? Send us a message and we’ll get back to you as soon as possible!
  </p>
  <div class="contact" style="max-width:600px; margin:0 auto; text-align:left; padding:2rem; background:#fff; border-radius:15px; box-shadow:0 8px 20px rgba(0,0,0,0.1); transition:0.3s;">
    <form action="https://formbold.com/s/your-form-id" method="POST">
      <label for="name">Full Name</label>
      <input type="text" id="name" name="name" required style="width:100%; padding:0.8rem; margin-bottom:1rem; border-radius:8px; border:1px solid #ccc; transition:0.3s;">
      
      <label for="email">Email</label>
      <input type="email" id="email" name="email" required style="width:100%; padding:0.8rem; margin-bottom:1rem; border-radius:8px; border:1px solid #ccc; transition:0.3s;">
      
      <label for="message">Message</label>
      <textarea id="message" name="message" rows="5" required style="width:100%; padding:0.8rem; margin-bottom:1rem; border-radius:8px; border:1px solid #ccc; transition:0.3s;"></textarea>
      
      <button type="submit" style="background:#ffda00; color:#333; padding:1rem 2rem; border:none; border-radius:50px; font-weight:bold; cursor:pointer; transition:0.3s;">
        Send Message
      </button>
    </form>
  </div>
</section>

<style>
/* Contact Inputs Hover */
#contact input:focus, #contact textarea:focus {
  border-color: #ffda00;
  box-shadow: 0 0 8px rgba(255, 218, 0, 0.5);
  outline: none;
}

/* Button Hover */
#contact button:hover {
  background: #e6c200;
  transform: scale(1.05);
  box-shadow: 0 6px 15px rgba(0,0,0,0.3);
}

/* Fade-in animation already exists for .fade-in sections */
</style>


<!-- Footer -->
<footer>
  &copy; 2025 My School. All rights reserved.
</footer>

<!-- Scroll Animation JS -->
<script>
const sections = document.querySelectorAll('section');

function revealSections() {
  const triggerBottom = window.innerHeight * 0.85;
  sections.forEach(section => {
    const sectionTop = section.getBoundingClientRect().top;
    if(sectionTop < triggerBottom){
      section.classList.add('visible');
    }
  });
}

window.addEventListener('scroll', revealSections);
window.addEventListener('load', revealSections);
</script>

</body>
</html>
