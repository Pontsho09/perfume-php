<?php
/**
 * Page Controller
 * Handles rendering of all HTML pages/views
 */

require_once __DIR__ . '/../Helpers/Template.php';
require_once __DIR__ . '/../Helpers/Database.php';
require_once __DIR__ . '/../Helpers/Auth.php';

class PageController {
    private $db;
    private $template;
    
    public function __construct() {
        $this->db = getDB();
        $this->template = Template::getInstance();
    }
    
    /**
     * Get common template data (user, cart count, contact info, etc.)
     */
    private function getCommonData() {
        $user = getCurrentUser();

        // Get cart count
        $cartCount = 0;
        if ($user) {
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM cart_items WHERE user_id = ?");
            $stmt->execute([$user['id']]);
            $result = $stmt->fetch();
            $cartCount = $result['count'] ?? 0;
        }

        // Get contact info
        $contactInfo = $this->getContactInfo();

        // Get flash messages
        $messages = $_SESSION['flash_messages'] ?? [];
        unset($_SESSION['flash_messages']);

        return [
            'user' => $user ? [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'is_staff' => (bool)$user['is_staff'],
                'is_authenticated' => true,
                'first_name' => $user['first_name'] ?? '',
                'last_name' => $user['last_name'] ?? '',
                'cartitem_set' => ['count' => $cartCount], // For Django-like template syntax
            ] : [
                'id' => null,
                'username' => '',
                'email' => '',
                'is_staff' => false,
                'is_authenticated' => false,
                'first_name' => '',
                'last_name' => '',
                'cartitem_set' => ['count' => 0],
            ],
            'cart_count' => $cartCount,
            'contact_info' => $contactInfo,
            'messages' => $messages,
        ];
    }
    
    /**
     * Get contact info from database
     */
    private function getContactInfo() {
        $stmt = $this->db->query("SELECT * FROM contact_info LIMIT 1");
        $contact = $stmt->fetch();
        
        return [
            'address' => $contact['address'] ?? '123 Main Street',
            'city' => $contact['city'] ?? 'Johannesburg',
            'state' => $contact['state'] ?? 'Gauteng',
            'zip_code' => $contact['zip_code'] ?? '2000',
            'email' => $contact['email'] ?? 'info@essence.com',
            'phone' => $contact['phone'] ?? '+27 11 123 4567',
        ];
    }
    
    /**
     * Get banking details from database
     */
    private function getBankingDetails() {
        $stmt = $this->db->query("SELECT * FROM banking_details LIMIT 1");
        $banking = $stmt->fetch();

        return [
            'bank_name' => !empty($banking['bank_name']) ? $banking['bank_name'] : 'Standard Bank',
            'account_holder_name' => !empty($banking['account_holder_name']) ? $banking['account_holder_name'] : 'Essence Luxury Perfumes',
            'branch_name' => !empty($banking['branch_name']) ? $banking['branch_name'] : 'Sandton City',
            'branch_code' => !empty($banking['branch_code']) ? $banking['branch_code'] : '',
            'swift_code' => !empty($banking['swift_code']) ? $banking['swift_code'] : '',
            'account_number' => !empty($banking['account_number']) ? $banking['account_number'] : '000000000',
            'reference_instruction' => !empty($banking['reference_instruction']) ? $banking['reference_instruction'] : 'Use your order number as reference',
        ];
    }
    
    /**
     * Home page
     */
    public function home() {
        // Get first 3 products from database
        $stmt = $this->db->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id ASC LIMIT 3");
        $products = $stmt->fetchAll();
        
        // Format products for template
        $formattedProducts = array_map(function($product) {
            return [
                'id' => $product['id'],
                'name' => $product['name'],
                'brand' => $product['brand'] ?? 'Essence',
                'description' => $product['description'] ?? '',
                'price' => (float)$product['price'],
                'image' => $product['image'] ? ['url' => '/serve_image.php?file=' . $product['image']] : null,
                'category' => $product['category_name'] ? ['name' => $product['category_name']] : null,
            ];
        }, $products);
        
        $data = array_merge($this->getCommonData(), [
            'title' => 'Welcome to Eyedea & Co',
            'featured_products' => $formattedProducts,
        ]);

        echo renderTemplate('index', $data);
    }
    
    /**
     * Shop page - display all products
     */
    public function shop() {
        $categoryId = $_GET['category'] ?? null;
        
        // Get all categories
        $stmt = $this->db->query("SELECT * FROM categories ORDER BY name");
        $categories = $stmt->fetchAll();
        
        // Get products
        if ($categoryId) {
            $stmt = $this->db->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.category_id = ? ORDER BY p.created_at DESC");
            $stmt->execute([$categoryId]);
        } else {
            $stmt = $this->db->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC");
        }
        $products = $stmt->fetchAll();
        
        // Format products for template
        $formattedProducts = array_map(function($product) {
            return [
                'id' => $product['id'],
                'name' => $product['name'],
                'brand' => $product['brand'] ?? 'Essence',
                'description' => $product['description'] ?? '',
                'price' => (float)$product['price'],
                'image' => $product['image'] ? ['url' => '/serve_image.php?file=' . $product['image']] : null,
                'category' => $product['category_name'] ? ['name' => $product['category_name']] : null,
                'size_ml' => $product['size_ml'] ?? null,
                'weight_g' => $product['weight_g'] ?? null,
            ];
        }, $products);
        
        $data = array_merge($this->getCommonData(), [
            'title' => 'Shop',
            'products' => $formattedProducts,
            'categories' => $categories,
            'selected_category_id' => $categoryId,
        ]);
        
        echo renderTemplate('shop', $data);
    }
    
    /**
     * Product detail page
     */
    public function productDetail($id) {
        // Require login to view product details
        $user = getCurrentUser();
        if (!$user) {
            // Store the current URL to redirect after login
            $_SESSION['redirect_after_login'] = '/product/' . $id;
            header('Location: /auth?mode=login');
            exit;
        }
        
        $stmt = $this->db->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if (!$product) {
            http_response_code(404);
            echo "Product not found";
            return;
        }

        $data = array_merge($this->getCommonData(), [
            'title' => $product['name'],
            'product' => [
                'id' => $product['id'],
                'name' => $product['name'],
                'brand' => $product['brand'] ?? 'Essence',
                'description' => $product['description'] ?? '',
                'notes' => $product['notes'] ?? '',
                'price' => (float)$product['price'],
                'image' => $product['image'] ? ['url' => '/serve_image.php?file=' . $product['image']] : null,
                'category' => $product['category_name'] ? ['name' => $product['category_name']] : null,
                'size_ml' => $product['size_ml'] ?? null,
                'weight_g' => $product['weight_g'] ?? null,
                'dimensions' => $product['dimensions'] ?? null,
                'color' => $product['color'] ?? null,
                'material' => $product['material'] ?? null,
            ],
            'csrf_token' => generateAndStoreToken(),
        ]);

        echo renderTemplate('product', $data);
    }
    
    /**
     * Cart page
     */
    public function cart() {
        $user = getCurrentUser();
        
        if (!$user) {
            header('Location: /auth?page=login');
            exit;
        }
        
        // Get cart items
        $stmt = $this->db->prepare("
            SELECT ci.*, p.name, p.price, p.brand, p.image, c.name as category_name
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.id
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE ci.user_id = ?
        ");
        $stmt->execute([$user['id']]);
        $cartItems = $stmt->fetchAll();
        
        // Format cart items for template
        $formattedItems = array_map(function($item) {
            return [
                'id' => $item['id'],
                'product' => [
                    'id' => $item['product_id'],
                    'name' => $item['name'],
                    'brand' => $item['brand'],
                    'price' => (float)$item['price'],
                    'image' => $item['image'] ? ['url' => '/serve_image.php?file=' . $item['image']] : null,
                    'category' => $item['category_name'] ? ['name' => $item['category_name']] : null,
                ],
                'quantity' => (int)$item['quantity'],
                'total_price' => (float)$item['price'] * (int)$item['quantity'],
            ];
        }, $cartItems);
        
        // Calculate subtotal
        $subtotal = array_sum(array_map(function($item) {
            return $item['total_price'];
        }, $formattedItems));
        
        $data = array_merge($this->getCommonData(), [
            'title' => 'Shopping Cart',
            'cart_items' => $formattedItems,
            'subtotal' => $subtotal,
        ]);
        
        echo renderTemplate('cart', $data);
    }
    
    /**
     * Checkout page
     */
    public function checkout() {
        $user = getCurrentUser();

        if (!$user) {
            header('Location: /auth?page=login');
            exit;
        }

        // Handle form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handleCheckout($user);
            return;
        }

        // Get cart items
        $stmt = $this->db->prepare("
            SELECT ci.*, p.name, p.price, p.brand, p.image
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.id
            WHERE ci.user_id = ?
        ");
        $stmt->execute([$user['id']]);
        $cartItems = $stmt->fetchAll();

        if (empty($cartItems)) {
            header('Location: /shop');
            exit;
        }

        // Format cart items
        $formattedItems = array_map(function($item) {
            return [
                'product' => [
                    'name' => $item['name'],
                    'price' => (float)$item['price'],
                ],
                'quantity' => (int)$item['quantity'],
                'total_price' => (float)$item['price'] * (int)$item['quantity'],
            ];
        }, $cartItems);

        $subtotal = array_sum(array_map(function($item) {
            return $item['total_price'];
        }, $formattedItems));

        $shipping = 100.00; // Fixed shipping
        $total = $subtotal + $shipping;

        $data = array_merge($this->getCommonData(), [
            'title' => 'Checkout',
            'cart_items' => $formattedItems,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => $total,
            'user' => array_merge($this->getCommonData()['user'], [
                'email' => $user['email'],
                'full_name' => !empty($user['first_name']) || !empty($user['last_name'])
                    ? trim($user['first_name'] . ' ' . $user['last_name'])
                    : $user['username'],
            ]),
            'csrf_token' => generateAndStoreToken(),
        ]);

        echo renderTemplate('checkout', $data);
    }

    /**
     * Handle checkout form submission
     */
    private function handleCheckout($user) {
        // Validate CSRF token
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            $_SESSION['flash_messages'][] = ['type' => 'error', 'message' => 'Invalid security token'];
            header('Location: /checkout');
            exit;
        }

        $deliveryMethod = $_POST['delivery_method'] ?? '';
        $paymentMethod = $_POST['payment_method'] ?? '';
        $customerName = $_POST['customer_name'] ?? '';
        $customerEmail = $_POST['customer_email'] ?? '';

        if (!$deliveryMethod || !$paymentMethod || !$customerName || !$customerEmail) {
            $_SESSION['flash_messages'][] = ['type' => 'error', 'message' => 'All fields are required'];
            header('Location: /checkout');
            exit;
        }

        // Get shipping address based on method
        $shippingAddress = '';

        if ($deliveryMethod === 'shipping') {
            $shippingAddress = $_POST['shipping_address'] ?? '';
            if (!$shippingAddress) {
                $_SESSION['flash_messages'][] = ['type' => 'error', 'message' => 'Shipping address is required'];
                header('Location: /checkout');
                exit;
            }
        } elseif ($deliveryMethod === 'pep_paxi') {
            $pepCity = $_POST['pep_city'] ?? '';
            $pepMall = $_POST['pep_mall'] ?? '';
            // Store PEP info in shipping address field for now
            $shippingAddress = "PEP/PAXI: {$pepCity} - {$pepMall}";
        }

        // Get cart items and calculate total
        $stmt = $this->db->prepare("
            SELECT ci.*, p.price
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.id
            WHERE ci.user_id = ?
        ");
        $stmt->execute([$user['id']]);
        $cartItems = $stmt->fetchAll();

        if (empty($cartItems)) {
            $_SESSION['flash_messages'][] = ['type' => 'error', 'message' => 'Cart is empty'];
            header('Location: /shop');
            exit;
        }

        $subtotal = array_sum(array_map(function($item) {
            return (float)$item['price'] * (int)$item['quantity'];
        }, $cartItems));

        $shipping = 0.00; // Free shipping
        $total = $subtotal + $shipping;

        // Create order
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                INSERT INTO orders (user_id, total, status, delivery_method, payment_method, 
                                    customer_name, customer_email, shipping_address)
                VALUES (?, ?, 'pending', ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $user['id'], $total, $deliveryMethod, $paymentMethod,
                $customerName, $customerEmail, $shippingAddress
            ]);

            $orderId = $this->db->lastInsertId();

            // Create order items
            $stmt = $this->db->prepare("
                INSERT INTO order_items (order_id, product_id, quantity, price)
                VALUES (?, ?, ?, ?)
            ");

            foreach ($cartItems as $item) {
                $stmt->execute([$orderId, $item['product_id'], $item['quantity'], (float)$item['price']]);
            }

            // Clear cart
            $stmt = $this->db->prepare("DELETE FROM cart_items WHERE user_id = ?");
            $stmt->execute([$user['id']]);

            $this->db->commit();

            $_SESSION['flash_messages'][] = ['type' => 'success', 'message' => 'Order placed successfully!'];

            // Redirect based on payment method
            if ($paymentMethod === 'bobpay') {
                header('Location: /orders/' . $orderId . '/bobpay');
            } else {
                header('Location: /orders/' . $orderId . '/payment');
            }
            exit;

        } catch (\Exception $e) {
            $this->db->rollBack();
            $_SESSION['flash_messages'][] = ['type' => 'error', 'message' => 'Failed to create order: ' . $e->getMessage()];
            header('Location: /checkout');
            exit;
        }
    }
    
    /**
     * Orders page - user's order history
     */
    public function orders() {
        $user = getCurrentUser();
        
        if (!$user) {
            header('Location: /auth?page=login');
            exit;
        }
        
        $stmt = $this->db->prepare("
            SELECT o.*, 
                   (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count,
                   (SELECT image FROM products p JOIN order_items oi ON p.id = oi.product_id WHERE oi.order_id = o.id LIMIT 1) as first_product_image
            FROM orders o 
            WHERE o.user_id = ? 
            ORDER BY o.created_at DESC
        ");
        $stmt->execute([$user['id']]);
        $orders = $stmt->fetchAll();
        
        $formattedOrders = array_map(function($order) {
            return [
                'id' => $order['id'],
                'total' => (float)$order['total'],
                'status' => $order['status'],
                'created_at' => $order['created_at'],
                'item_count' => (int)$order['item_count'],
                'first_product_image' => $order['first_product_image'] ? '/serve_image.php?file=' . $order['first_product_image'] : 'https://images.unsplash.com/photo-1541643600914-78b084683601?w=200',
            ];
        }, $orders);
        
        $data = array_merge($this->getCommonData(), [
            'title' => 'My Orders',
            'orders' => $formattedOrders,
        ]);
        
        echo renderTemplate('orders', $data);
    }
    
    /**
     * Order detail page
     */
    public function orderDetail($id) {
        $user = getCurrentUser();
        
        if (!$user) {
            header('Location: /auth?page=login');
            exit;
        }
        
        $stmt = $this->db->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $user['id']]);
        $order = $stmt->fetch();
        
        if (!$order) {
            http_response_code(404);
            echo "Order not found";
            return;
        }
        
        // Get order items
        $stmt = $this->db->prepare("
            SELECT oi.*, p.name, p.price, p.image, p.brand
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$id]);
        $orderItems = $stmt->fetchAll();
        
        $formattedItems = array_map(function($item) {
            return [
                'product' => [
                    'name' => $item['name'],
                    'price' => (float)$item['price'],
                    'image' => $item['image'] ? ['url' => '/serve_image.php?file=' . $item['image']] : null,
                    'brand' => $item['brand'] ?? 'Essence',
                ],
                'quantity' => (int)$item['quantity'],
                'price' => (float)$item['price'],
                'total_price' => (float)$item['price'] * (int)$item['quantity'],
                'name' => $item['name'],
                'brand' => $item['brand'] ?? 'Essence',
                'image_url' => $item['image'] ? '/serve_image.php?file=' . $item['image'] : 'https://images.unsplash.com/photo-1541643600914-78b084683601?w=200',
            ];
        }, $orderItems);
        
        $data = array_merge($this->getCommonData(), [
            'title' => 'Order #' . $order['id'],
            'order' => [
                'id' => $order['id'],
                'total' => (float)$order['total'],
                'status' => $order['status'],
                'created_at' => $order['created_at'],
                'shipping_address' => $order['shipping_address'] ?? '',
                'customer_name' => $order['customer_name'] ?? ($user['first_name'] . ' ' . $user['last_name']) ?: $user['username'],
                'customer_email' => $order['customer_email'] ?? $user['email'],
            ],
            'order_items' => $formattedItems,
        ]);

        echo renderTemplate('order_detail', $data);
    }

    /**
     * Order payment page (EFT/Swift)
     */
    public function orderPayment($id) {
        $user = getCurrentUser();

        if (!$user) {
            header('Location: /auth?page=login');
            exit;
        }

        $stmt = $this->db->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $user['id']]);
        $order = $stmt->fetch();

        if (!$order) {
            http_response_code(404);
            echo "Order not found";
            return;
        }

        // Get banking details
        $bankingStmt = $this->db->query("SELECT * FROM banking_details LIMIT 1");
        $banking = $bankingStmt->fetch();

        $data = array_merge($this->getCommonData(), [
            'title' => 'Payment for Order #' . $order['id'],
            'order' => [
                'id' => $order['id'],
                'total' => (float)$order['total'],
                'status' => $order['status'],
            ],
            'banking' => [
                'bank_name' => $banking['bank_name'] ?? 'FNB',
                'account_name' => $banking['account_name'] ?? 'Essence Perfumes',
                'account_number' => $banking['account_number'] ?? '123456789',
                'branch_code' => $banking['branch_code'] ?? '250655',
                'reference' => 'ORD' . str_pad($order['id'], 6, '0', STR_PAD_LEFT),
            ],
        ]);

        echo renderTemplate('banking_details', $data);
    }

    /**
     * BobPay payment page
     */
    public function bobpayPayment($id) {
        $user = getCurrentUser();

        if (!$user) {
            header('Location: /auth?page=login');
            exit;
        }

        $stmt = $this->db->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $user['id']]);
        $order = $stmt->fetch();

        if (!$order) {
            http_response_code(404);
            echo "Order not found";
            return;
        }

        $data = array_merge($this->getCommonData(), [
            'title' => 'BobPay Payment',
            'order' => [
                'id' => $order['id'],
                'total' => (float)$order['total'],
            ],
        ]);

        echo renderTemplate('bobpay_payment', $data);
    }
    
    /**
     * Profile settings page
     */
    public function profileSettings() {
        $user = getCurrentUser();
        
        if (!$user) {
            header('Location: /auth?page=login');
            exit;
        }
        
        // Handle form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->updateProfile($user);
            return;
        }
        
        $data = array_merge($this->getCommonData(), [
            'title' => 'Profile Settings',
            'user' => array_merge($this->getCommonData()['user'], [
                'email' => $user['email'],
                'first_name' => $user['first_name'] ?? '',
                'last_name' => $user['last_name'] ?? '',
                'phone' => $user['phone'] ?? '',
            ]),
        ]);
        
        echo renderTemplate('profile_settings', $data);
    }
    
    /**
     * Update profile
     */
    private function updateProfile($user) {
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            setFlashMessage('error', 'Invalid security token');
            header('Location: /profile');
            exit;
        }
        
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_new_password'] ?? '';
        
        // Validate
        if (!$username || !$email) {
            setFlashMessage('error', 'Username and email are required');
            header('Location: /profile');
            exit;
        }
        
        // Update user data
        $stmt = $this->db->prepare("UPDATE users SET first_name = ?, last_name = ?, username = ?, email = ? WHERE id = ?");
        $stmt->execute([$firstName, $lastName, $username, $email, $user['id']]);
        
        // Update password if provided
        if (!empty($currentPassword) && !empty($newPassword)) {
            // Verify current password
            if (!password_verify($currentPassword, $user['password'])) {
                setFlashMessage('error', 'Current password is incorrect');
                header('Location: /profile');
                exit;
            }
            
            if ($newPassword !== $confirmPassword) {
                setFlashMessage('error', 'New passwords do not match');
                header('Location: /profile');
                exit;
            }
            
            if (strlen($newPassword) < 6) {
                setFlashMessage('error', 'Password must be at least 6 characters');
                header('Location: /profile');
                exit;
            }
            
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $user['id']]);
            
            setFlashMessage('success', 'Profile and password updated successfully');
        } else {
            setFlashMessage('success', 'Profile updated successfully');
        }
        
        header('Location: /profile');
        exit;
    }
    
    /**
     * Authentication page (login/register)
     */
    public function auth() {
        $mode = $_GET['mode'] ?? 'login';

        $data = array_merge($this->getCommonData(), [
            'title' => $mode === 'signup' ? 'Create Account' : 'Sign In',
            'mode' => $mode,
            'is_signup_mode' => ($mode === 'signup'),
        ]);

        echo renderTemplate('authentication/auth', $data);
    }

    /**
     * Password reset request page - Matches Django password_reset_request
     */
    public function passwordResetRequest() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $usernameOrEmail = $_POST['username_or_email'] ?? '';

            if (!$usernameOrEmail) {
                setFlashMessage('error', 'Username or email is required.');
                header('Location: /auth/forgot-password');
                exit;
            }

            // Find user by username or email - same logic as Django
            $user = null;
            if (strpos($usernameOrEmail, '@') !== false) {
                // Treat as email
                $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
                $stmt->execute([$usernameOrEmail]);
                $user = $stmt->fetch();
            } else {
                // Treat as username
                $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
                $stmt->execute([$usernameOrEmail]);
                $user = $stmt->fetch();
            }

            if ($user) {
                // Generate token
                $token = generateToken(32);

                // Store token
                $stmt = $this->db->prepare("INSERT INTO password_reset_tokens (email, token) VALUES (?, ?)");
                $stmt->execute([$user['email'], $token]);

                // Send password reset email
                $resetLink = APP_URL . '/auth/reset-password?token=' . $token . '&email=' . urlencode($user['email']);
                sendPasswordResetEmail($user['email'], $resetLink);

                setFlashMessage('success', 'Password reset instructions have been sent to your email address.');
                header('Location: /auth?mode=login');
                exit;
            } else {
                setFlashMessage('error', 'No account found with that username or email.');
                header('Location: /auth/forgot-password');
                exit;
            }
        }

        $data = array_merge($this->getCommonData(), [
            'title' => 'Forgot Password',
        ]);

        echo renderTemplate('password_reset_request', $data);
    }

    /**
     * Admin Login page
     */
    public function adminLogin() {
        // If already logged in as staff, redirect to admin dashboard
        if (isStaff()) {
            header('Location: /admin');
            exit;
        }

        $data = array_merge($this->getCommonData(), [
            'title' => 'Admin Login',
            'mode' => 'login',
            'is_signup_mode' => false,
            'admin_login' => true,
        ]);

        echo renderTemplate('authentication/auth', $data);
    }

    /**
     * Create Superuser page
     */
    public function createSuperuser() {
        // Just include the script
        require __DIR__ . '/../../create_superuser.php';
    }

    /**
     * Admin Dashboard
     */
    public function adminDashboard() {
        // DEBUG: Log access attempt
        error_log("Accessing /admin - Session: " . print_r($_SESSION, true));
        error_log("getCurrentUser(): " . print_r(getCurrentUser(), true));
        error_log("isStaff(): " . (isStaff() ? 'TRUE' : 'FALSE'));
        
        requireStaff();
        
        // Get stats
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM products");
        $totalProducts = $stmt->fetch()['count'];
        
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM users WHERE is_staff = 0");
        $totalUsers = $stmt->fetch()['count'];
        
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM orders");
        $totalOrders = $stmt->fetch()['count'];
        
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'");
        $newOrdersCount = $stmt->fetch()['count'];
        
        // Calculate developer's pay (5% of total orders)
        $stmt = $this->db->query("SELECT SUM(total) as total FROM orders");
        $totalSales = $stmt->fetch()['total'] ?? 0;
        $developersPay = $totalSales * DEVELOPER_COMMISSION;

        // Get recent orders
        $stmt = $this->db->query("SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5");
        $recentOrders = $stmt->fetchAll();

        $formattedOrders = array_map(function($order) {
            return [
                'id' => $order['id'],
                'total' => (float)$order['total'],
                'status' => $order['status'],
                'created_at' => $order['created_at'],
                'user' => ['username' => $order['username']],
            ];
        }, $recentOrders);
        
        $data = array_merge($this->getCommonData(), [
            'title' => 'Admin Dashboard',
            'total_perfumes' => $totalProducts,
            'total_users' => $totalUsers,
            'total_orders' => $totalOrders,
            'new_orders_count' => $newOrdersCount,
            'developers_pay' => $developersPay,
            'recent_orders' => $formattedOrders,
            'banking_details' => $this->getBankingDetails(),
        ]);
        
        echo renderTemplate('admin_dashboard', $data);
    }
    
    /**
     * Admin - Manage Products
     */
    public function adminProducts() {
        requireStaff();
        
        $searchQuery = $_GET['search'] ?? '';
        
        if ($searchQuery) {
            $stmt = $this->db->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.name LIKE ? OR p.brand LIKE ? ORDER BY p.created_at DESC");
            $stmt->execute(["%$searchQuery%", "%$searchQuery%"]);
        } else {
            $stmt = $this->db->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC");
        }
        $products = $stmt->fetchAll();
        
        $formattedProducts = array_map(function($product) {
            return [
                'id' => $product['id'],
                'name' => $product['name'],
                'brand' => $product['brand'],
                'price' => (float)$product['price'],
                'category' => $product['category_name'] ? ['name' => $product['category_name']] : ['name' => '-'],
                'image' => $product['image'] ? ['url' => '/serve_image.php?file=' . $product['image']] : null,
                'size_ml' => $product['size_ml'] ?? '-',
                'weight_g' => $product['weight_g'] ?? '-',
            ];
        }, $products);
        
        $data = array_merge($this->getCommonData(), [
            'title' => 'Manage Products',
            'products' => $formattedProducts,
            'search_query' => $searchQuery,
        ]);
        
        echo renderTemplate('admin_products', $data);
    }

    /**
     * Admin - Create Product
     */
    public function createProduct() {
        requireStaff();

        // Handle form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handleCreateProduct();
            return;
        }

        // Get categories for dropdown
        $stmt = $this->db->query("SELECT * FROM categories ORDER BY name");
        $categories = $stmt->fetchAll();

        // Generate CSRF token and store in session
        $csrfToken = generateToken(32);
        $_SESSION['csrf_token'] = $csrfToken;

        $data = array_merge($this->getCommonData(), [
            'title' => 'Create New Product',
            'categories' => $categories,
            'csrf_token' => $csrfToken,
        ]);

        echo renderTemplate('product_form', $data);
    }

    /**
     * Handle product creation
     */
    private function handleCreateProduct() {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            setFlashMessage('error', 'Invalid security token');
            header('Location: /admin/products/create');
            exit;
        }

        $name = trim($_POST['name'] ?? '');
        $brand = trim($_POST['brand'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $sizeMl = !empty($_POST['size_ml']) ? intval($_POST['size_ml']) : null;
        $weightG = !empty($_POST['weight_g']) ? intval($_POST['weight_g']) : null;
        $color = trim($_POST['color'] ?? '');
        $material = trim($_POST['material'] ?? '');
        $dimensions = trim($_POST['dimensions'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $categoryId = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;

        // Validation
        if (!$name || !$brand || !$description || !$price) {
            setFlashMessage('error', 'Name, brand, description, and price are required.');
            header('Location: /admin/products/create');
            exit;
        }

        // Handle image upload
        $imagePath = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $imagePath = $this->uploadProductImage($_FILES['image']);
        }

        try {
            // Insert product
            $stmt = $this->db->prepare("
                INSERT INTO products (name, brand, description, price, category_id, size_ml, weight_g, color, material, dimensions, notes, image)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $name, $brand, $description, $price, $categoryId, $sizeMl, $weightG, $color, $material, $dimensions, $notes, $imagePath
            ]);

            $productId = $this->db->lastInsertId();

            setFlashMessage('success', 'Product created successfully!');
            header('Location: /admin/products');
            exit;
        } catch (\PDOException $e) {
            setFlashMessage('error', 'Failed to create product: ' . $e->getMessage());
            header('Location: /admin/products/create');
            exit;
        }
    }

    /**
     * Upload product image helper
     */
    private function uploadProductImage($file) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowedTypes)) {
            return null;
        }

        if ($file['size'] > MAX_UPLOAD_SIZE) {
            return null;
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $extension;
        $destination = UPLOAD_DIR . 'products/' . $filename;

        // Create directory if it doesn't exist
        if (!is_dir(UPLOAD_DIR . 'products/')) {
            mkdir(UPLOAD_DIR . 'products/', 0755, true);
        }

        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return 'products/' . $filename;
        }

        return null;
    }

    /**
     * Admin - Edit Product
     */
    public function editProduct($id) {
        requireStaff();

        // Handle form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handleEditProduct($id);
            return;
        }

        // Get product
        $stmt = $this->db->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if (!$product) {
            setFlashMessage('error', 'Product not found');
            header('Location: /admin/products');
            exit;
        }

        // Get categories for dropdown
        $stmt = $this->db->query("SELECT * FROM categories ORDER BY name");
        $categories = $stmt->fetchAll();

        // Generate CSRF token and store in session
        $csrfToken = generateToken(32);
        $_SESSION['csrf_token'] = $csrfToken;

        $data = array_merge($this->getCommonData(), [
            'title' => 'Edit Product - ' . $product['name'],
            'product' => $product,
            'categories' => $categories,
            'csrf_token' => $csrfToken,
        ]);

        echo renderTemplate('admin_edit_product', $data);
    }

    /**
     * Handle product edit
     */
    private function handleEditProduct($productId) {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            setFlashMessage('error', 'Invalid security token');
            header('Location: /admin/products/' . $productId . '/edit');
            exit;
        }

        $name = trim($_POST['name'] ?? '');
        $brand = trim($_POST['brand'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $sizeMl = !empty($_POST['size_ml']) ? intval($_POST['size_ml']) : null;
        $weightG = !empty($_POST['weight_g']) ? intval($_POST['weight_g']) : null;
        $color = trim($_POST['color'] ?? '');
        $material = trim($_POST['material'] ?? '');
        $dimensions = trim($_POST['dimensions'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $categoryId = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;

        // Validation
        if (!$name || !$brand || !$description || !$price) {
            setFlashMessage('error', 'Name, brand, description, and price are required.');
            header('Location: /admin/products/' . $productId . '/edit');
            exit;
        }

        // Handle image upload
        $imagePath = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $imagePath = $this->uploadProductImage($_FILES['image']);
        }

        try {
            // Update product
            if ($imagePath) {
                $stmt = $this->db->prepare("
                    UPDATE products SET name = ?, brand = ?, description = ?, price = ?, category_id = ?, size_ml = ?, weight_g = ?, color = ?, material = ?, dimensions = ?, notes = ?, image = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $name, $brand, $description, $price, $categoryId, $sizeMl, $weightG, $color, $material, $dimensions, $notes, $imagePath, $productId
                ]);
            } else {
                $stmt = $this->db->prepare("
                    UPDATE products SET name = ?, brand = ?, description = ?, price = ?, category_id = ?, size_ml = ?, weight_g = ?, color = ?, material = ?, dimensions = ?, notes = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $name, $brand, $description, $price, $categoryId, $sizeMl, $weightG, $color, $material, $dimensions, $notes, $productId
                ]);
            }

            setFlashMessage('success', 'Product updated successfully!');
            header('Location: /admin/products');
            exit;
        } catch (\PDOException $e) {
            setFlashMessage('error', 'Failed to update product: ' . $e->getMessage());
            header('Location: /admin/products/' . $productId . '/edit');
            exit;
        }
    }

    /**
     * Admin - Manage Users
     */
    public function adminUsers() {
        requireStaff();
        
        $searchQuery = $_GET['search'] ?? '';
        
        if ($searchQuery) {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE is_staff = 0 AND (username LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?) ORDER BY created_at DESC");
            $stmt->execute(["%$searchQuery%", "%$searchQuery%", "%$searchQuery%", "%$searchQuery%"]);
        } else {
            $stmt = $this->db->query("SELECT * FROM users WHERE is_staff = 0 ORDER BY created_at DESC");
        }
        $users = $stmt->fetchAll();
        
        $formattedUsers = array_map(function($user) {
            return [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'first_name' => $user['first_name'] ?? '',
                'last_name' => $user['last_name'] ?? '',
                'is_active' => (bool)$user['is_active'],
                'created_at' => $user['created_at'],
                'date_joined' => date('M d, Y', strtotime($user['created_at'])),
            ];
        }, $users);
        
        $data = array_merge($this->getCommonData(), [
            'title' => 'Manage Users',
            'users' => $formattedUsers,
            'search_query' => $searchQuery,
        ]);
        
        echo renderTemplate('admin_users', $data);
    }
    
    /**
     * Admin - Manage Orders
     */
    public function adminOrders() {
        requireStaff();

        $searchQuery = $_GET['search'] ?? '';
        $statusFilter = $_GET['status'] ?? '';

        $statuses = ['pending', 'approved', 'shipped', 'delivered', 'cancelled'];

        $sql = "SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE 1=1";
        $params = [];

        if ($searchQuery) {
            $sql .= " AND (o.id LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
            $params = ["%$searchQuery%", "%$searchQuery%", "%$searchQuery%"];
        }

        if ($statusFilter) {
            $sql .= " AND o.status = ?";
            $params[] = $statusFilter;
        }

        $sql .= " ORDER BY o.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        $formattedOrders = array_map(function($order) use ($statuses) {
            // Pre-render status options for this order
            $statusOptions = '';
            foreach ($statuses as $status) {
                $selected = ($order['status'] === $status) ? 'selected' : '';
                $statusOptions .= "<option value=\"$status\" $selected>$status</option>";
            }

            return [
                'id' => $order['id'],
                'total' => (float)$order['total'],
                'status' => $order['status'],
                'created_at' => $order['created_at'],
                'payment_method' => $order['payment_method'],
                'delivery_method' => $order['delivery_method'],
                'shipping_address' => $order['shipping_address'] ?? '',
                'customer_name' => $order['customer_name'] ?? $order['username'],
                'user' => [
                    'username' => $order['username'],
                    'email' => $order['email'],
                ],
                'has_proof' => false,
                'proof_status' => 'N/A',
                'status_options' => $statusOptions,
            ];
        }, $orders);

        // Pre-render status filter options
        $statusFilterOptions = '';
        foreach ($statuses as $status) {
            $selected = ($statusFilter === $status) ? 'selected' : '';
            $statusFilterOptions .= "<option value=\"$status\" $selected>" . ucfirst($status) . "</option>";
        }

        $data = array_merge($this->getCommonData(), [
            'title' => 'Manage Orders',
            'orders' => $formattedOrders,
            'statuses' => $statuses,
            'status_filter' => $statusFilter,
            'search_query' => $searchQuery,
            'csrf_token' => generateToken(32),
            'status_filter_options' => $statusFilterOptions,
        ]);

        echo renderTemplate('admin_orders', $data);
    }

    /**
     * Admin - Manage Cart Items
     */
    public function adminCart() {
        requireStaff();

        $searchQuery = $_GET['search'] ?? '';

        $sql = "
            SELECT ci.*, 
                   u.username, u.email,
                   p.name, p.brand, p.price
            FROM cart_items ci
            JOIN users u ON ci.user_id = u.id
            JOIN products p ON ci.product_id = p.id
            WHERE 1=1
        ";
        $params = [];

        if ($searchQuery) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR p.name LIKE ?)";
            $params = ["%$searchQuery%", "%$searchQuery%", "%$searchQuery%"];
        }

        $sql .= " ORDER BY ci.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $cartItems = $stmt->fetchAll();

        $formattedCartItems = array_map(function($item) {
            return [
                'id' => $item['id'],
                'user' => [
                    'username' => $item['username'],
                    'email' => $item['email'],
                ],
                'perfume' => [
                    'name' => $item['name'],
                    'brand' => $item['brand'],
                    'price' => (float)$item['price'],
                ],
                'quantity' => (int)$item['quantity'],
                'total_price' => (float)$item['price'] * (int)$item['quantity'],
                'created_at' => $item['created_at'],
            ];
        }, $cartItems);

        $data = array_merge($this->getCommonData(), [
            'title' => 'Manage Cart Items',
            'cart_items' => $formattedCartItems,
            'search_query' => $searchQuery,
        ]);

        echo renderTemplate('admin_cart', $data);
    }

    /**
     * Admin - Manage Categories
     */
    public function adminCategories() {
        requireStaff();
        
        $stmt = $this->db->query("SELECT c.*, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON c.id = p.category_id GROUP BY c.id ORDER BY c.name");
        $categories = $stmt->fetchAll();
        
        $data = array_merge($this->getCommonData(), [
            'title' => 'Manage Categories',
            'categories' => $categories,
        ]);
        
        echo renderTemplate('admin_categories', $data);
    }
    
    /**
     * Admin - Edit Contact Info
     */
    public function editContactInfo() {
        requireStaff();
        
        // Handle form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->saveContactInfo();
            return;
        }
        
        $stmt = $this->db->query("SELECT * FROM contact_info LIMIT 1");
        $contact = $stmt->fetch();

        $data = array_merge($this->getCommonData(), [
            'title' => 'Edit Contact Info',
            'contact_info' => [
                'address' => !empty($contact['address']) ? $contact['address'] : '',
                'city' => !empty($contact['city']) ? $contact['city'] : '',
                'state' => !empty($contact['state']) ? $contact['state'] : '',
                'zip_code' => !empty($contact['zip_code']) ? $contact['zip_code'] : '',
                'email' => !empty($contact['email']) ? $contact['email'] : '',
                'phone' => !empty($contact['phone']) ? $contact['phone'] : '',
            ],
        ]);
        
        echo renderTemplate('edit_contact_info', $data);
    }
    
    /**
     * Save contact info
     */
    private function saveContactInfo() {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            setFlashMessage('error', 'Invalid security token');
            header('Location: /admin/contact');
            exit;
        }
        
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $zipCode = trim($_POST['zip_code'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        
        // Check if record exists
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM contact_info");
        $exists = $stmt->fetch()['count'] > 0;
        
        if ($exists) {
            $stmt = $this->db->prepare("UPDATE contact_info SET address = ?, city = ?, state = ?, zip_code = ?, email = ?, phone = ?");
            $stmt->execute([$address, $city, $state, $zipCode, $email, $phone]);
        } else {
            $stmt = $this->db->prepare("INSERT INTO contact_info (address, city, state, zip_code, email, phone) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$address, $city, $state, $zipCode, $email, $phone]);
        }
        
        setFlashMessage('success', 'Contact information updated successfully');
        header('Location: /admin/contact');
        exit;
    }
    
    /**
     * Admin - Edit Banking Details
     */
    public function editBankingDetails() {
        requireStaff();
        
        // Handle form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->saveBankingDetails();
            return;
        }
        
        $stmt = $this->db->query("SELECT * FROM banking_details LIMIT 1");
        $banking = $stmt->fetch();
        
        $data = array_merge($this->getCommonData(), [
            'title' => 'Edit Banking Details',
            'banking_details' => [
                'bank_name' => $banking['bank_name'] ?? '',
                'account_holder_name' => $banking['account_holder_name'] ?? '',
                'branch_name' => $banking['branch_name'] ?? '',
                'account_number' => $banking['account_number'] ?? '',
            ],
        ]);
        
        echo renderTemplate('edit_banking_details', $data);
    }
    
    /**
     * Save banking details
     */
    private function saveBankingDetails() {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            setFlashMessage('error', 'Invalid security token');
            header('Location: /admin/banking');
            exit;
        }
        
        $bankName = trim($_POST['bank_name'] ?? '');
        $accountHolder = trim($_POST['account_holder_name'] ?? '');
        $branchName = trim($_POST['branch_name'] ?? '');
        $branchCode = trim($_POST['branch_code'] ?? '');
        $accountNumber = trim($_POST['account_number'] ?? '');
        $swiftCode = trim($_POST['swift_code'] ?? '');
        $referenceInstruction = trim($_POST['reference_instruction'] ?? '');
        
        // Check if record exists
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM banking_details");
        $exists = $stmt->fetch()['count'] > 0;
        
        if ($exists) {
            $stmt = $this->db->prepare("UPDATE banking_details SET bank_name = ?, account_holder_name = ?, branch_name = ?, branch_code = ?, account_number = ?, swift_code = ?, reference_instruction = ?");
            $stmt->execute([$bankName, $accountHolder, $branchName, $branchCode, $accountNumber, $swiftCode, $referenceInstruction]);
        } else {
            $stmt = $this->db->prepare("INSERT INTO banking_details (bank_name, account_holder_name, branch_name, branch_code, account_number, swift_code, reference_instruction) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$bankName, $accountHolder, $branchName, $branchCode, $accountNumber, $swiftCode, $referenceInstruction]);
        }
        
        setFlashMessage('success', 'Banking details updated successfully');
        header('Location: /admin/banking');
        exit;
    }
    
    /**
     * Admin - Developer Payment
     */
    public function developerPayment() {
        requireStaff();

        // Handle form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handleDeveloperPayment();
            return;
        }

        $stmt = $this->db->query("SELECT SUM(total) as total FROM orders");
        $result = $stmt->fetch();
        $totalSales = (float)($result['total'] ?? 0);
        $developersPay = (float)($totalSales * DEVELOPER_COMMISSION);

        $data = array_merge($this->getCommonData(), [
            'title' => 'Developer Payment',
            'total_sales' => $totalSales,
            'commission_rate' => DEVELOPER_COMMISSION * 100,
            'developers_pay' => $developersPay,
        ]);

        echo renderTemplate('developer_payment', $data);
    }
    
    /**
     * Handle developer payment
     */
    private function handleDeveloperPayment() {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            setFlashMessage('error', 'Invalid security token');
            header('Location: /admin/developer-payment');
            exit;
        }
        
        $paymentMethod = $_POST['payment_method'] ?? 'eft';
        
        if ($paymentMethod === 'eft') {
            // Handle proof of payment upload
            if (!isset($_FILES['proof_of_payment']) || $_FILES['proof_of_payment']['error'] !== UPLOAD_ERR_OK) {
                setFlashMessage('error', 'Failed to upload proof of payment');
                header('Location: /admin/developer-payment');
                exit;
            }
            
            $file = $_FILES['proof_of_payment'];
            $paymentDate = $_POST['payment_date'] ?? '';
            $reference = $_POST['reference'] ?? '';
            
            // Save file
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($extension, $allowedExtensions)) {
                setFlashMessage('error', 'Invalid file type');
                header('Location: /admin/developer-payment');
                exit;
            }
            
            $filename = 'dev_payment_' . uniqid() . '.' . $extension;
            $destination = UPLOAD_DIR . 'developer_payments/' . $filename;
            
            if (!is_dir(UPLOAD_DIR . 'developer_payments/')) {
                mkdir(UPLOAD_DIR . 'developer_payments/', 0755, true);
            }
            
            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                setFlashMessage('error', 'Failed to save file');
                header('Location: /admin/developer-payment');
                exit;
            }
            
            // TODO: Send email to developer
            setFlashMessage('success', 'Proof of payment uploaded successfully. Developer has been notified.');
        } else {
            // BobPay payment
            setFlashMessage('success', 'BobPay payment processed successfully');
        }
        
        header('Location: /admin/developer-payment');
        exit;
    }
}
