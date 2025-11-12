<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    $errors = [];

    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $errors[] = "All fields are required.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if (empty($errors)) {
        // In a real application, you would send an email here
        $_SESSION['success'] = "Thank you for your message! We'll get back to you within 24 hours.";
        redirect('contact.php');
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <h1 class="display-4 text-center mb-5">Contact Us</h1>

            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0">Send us a Message</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Your Name</label>
                                        <input type="text" name="name" class="form-control" required
                                            value="<?php echo $_POST['name'] ?? ''; ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" name="email" class="form-control" required
                                            value="<?php echo $_POST['email'] ?? ''; ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Subject</label>
                                    <input type="text" name="subject" class="form-control" required
                                        value="<?php echo $_POST['subject'] ?? ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Message</label>
                                    <textarea name="message" class="form-control" rows="5"
                                        required><?php echo $_POST['message'] ?? ''; ?></textarea>
                                </div>
                                <button type="submit" class="btn btn-success">Send Message</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0">Visit Us</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <strong><i class="fas fa-map-marker-alt text-success me-2"></i>Address</strong>
                                <p class="mb-0">123 Flower Street<br>Garden City, GC 12345</p>
                            </div>
                            <div class="mb-3">
                                <strong><i class="fas fa-phone text-success me-2"></i>Phone</strong>
                                <p class="mb-0">(555) 123-4567</p>
                            </div>
                            <div class="mb-3">
                                <strong><i class="fas fa-envelope text-success me-2"></i>Email</strong>
                                <p class="mb-0">@raymundoavenue@gmail.com</p>
                            </div>
                            <div class="mb-3">
                                <strong><i class="fas fa-clock text-success me-2"></i>Hours</strong>
                                <p class="mb-0">
                                    Mon-Fri: 9AM-7PM<br>
                                    Sat: 10AM-6PM<br>
                                    Sun: 11AM-5PM
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>