<?php
include 'db_connect.php'; // This already starts the session

$message = '';
$message_type = 'info';

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $user_message = trim($_POST['message']);

    if (empty($name) || empty($email) || empty($user_message)) {
        $message = "Please fill in all fields.";
        $message_type = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = 'error';
    } else {
        // All good, insert into the database
        
        // This query matches your database table perfectly.
        $sql = "INSERT INTO messages (name, email, message) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $name, $email, $user_message);

        if ($stmt->execute()) {
            $message = "Thank you for your message! We will get back to you soon.";
            $message_type = 'success';
        } else {
            $message = "Error: " . $stmt->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Oronno Plants</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">
        <h1 class="section-title">Contact Us</h1>
        <p style="text-align: center; max-width: 600px; margin: -20px auto 40px auto; color: #555;">
            Have a question or a special request? We'd love to hear from you.
        </p>

        <div class="contact-container">
            <!-- Contact Form -->
            <div class="contact-form-container">
                <h2>Send Us a Message</h2>
                
                <?php if ($message): ?>
                <div class="form-message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
                <?php endif; ?>

                <form action="contact.php" method="POST">
                    <div class="form-group">
                        <label for="name">Your Name</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Your Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="message">Your Message</label>
                        <textarea id="message" name="message" rows="7" required></textarea>
                    </div>
                    <button type="submit" class="auth-btn">Send Message</button>
                </form>
            </div>

            <!-- Contact Info -->
            <div class="contact-info-container">
                <h2>Our Information</h2>
                <p>Feel free to reach out to us through any of these methods.</p>
                <div class="contact-info-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <div>
                        <h3>Address</h3>
                        <p>Nabinagar, Ashuliya, Savar, Dhaka, Bangladesh</p>
                    </div>
                </div>
                <div class="contact-info-item">
                    <i class="fas fa-phone-alt"></i>
                    <div>
                        <h3>Phone</h3>
                        <p>+88 019 202021 57</p>
                    </div>
                </div>
                <div class="contact-info-item">
                    <i class="fas fa-envelope"></i>
                    <div>
                        <h3>Email</h3>
                        <p>oronnoplants@gmail.com</p>
                    </div>
                </div>
                
                <h3>Follow Us</h3>
                <div class="contact-social-icons">
                    <!-- ******************* THIS IS THE FIX ******************* -->
                    <!-- 1. Changed 'hhtps' to 'https' -->
                    <!-- 2. Changed 'fa-whattsapp' to 'fa-whatsapp' -->
                    <!-- 3. Changed 'fa-phone' (for mail) to 'fa-envelope' -->
                    <!-- ******************************************************* -->
                    <a href="https://www.facebook.com/oronnoplants" target="_blank" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                    <a href="https://www.instagram.com/oronnoplants" target="_blank" class="social-icon"><i class="fab fa-instagram"></i></a>
                    <a href="https://wa.me/+8801920202157" target="_blank" class="social-icon"><i class="fab fa-whatsapp"></i></a>
                    <a href="tel:+8801920202157" class="social-icon"><i class="fas fa-phone-alt"></i></a>
                    <a href="mailto:oronnoplants@gmail.com" class="social-icon"><i class="fas fa-envelope"></i></a>
                </div>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>

