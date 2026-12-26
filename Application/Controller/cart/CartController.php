<?php
    declare(strict_types=1);

    namespace Application\Controller\cart;    

    use App\Core\Controller;
    use Application\model\classes\Entity\Product;    
    use Application\model\classes\Query;
    use Application\model\classes\Validate;

    class CartController extends Controller
    {        

        public function __construct(
            private Validate $validate,
            private Query $query,                  
        ) {}
        
        public function index() : void
        {            
            // Unserialize cart and get total price
            $total = 0;
            $products = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];

            if(count($products) > 0) {
                foreach($products as $item) {                    
                    $total += $item->price * $item->qty;                    
                }
            }
            
            $this->render('cart/index_view.twig', [
                'menus'       =>  $this->showNavLinks(),
                'session'     =>  $_SESSION,                        
                'active'      =>  'catalog', 
                'products'    =>  $products,
                'total'       =>  $total,
                'empty_cart'  =>  empty($products)
            ]);
        }

        public function add($id = null) : void 
        {                       
            if($_SERVER['REQUEST_METHOD'] == "POST") {
                $fields = [
                    'product_id'  =>  $id,
                    'quantity'    =>  $this->validate->test_input($_POST['quantity']),
                ];

                $result = $this->query->selectOneBy('products', 'id', $fields['product_id']);              
                $result['qty'] = intval($fields['quantity']);
                $result['price'] = floatval($result['price']);
                
                //$product = new Product($result);
                $product = new Product(...$result);

                if($this->validate->validate_form($fields)) { 
                    // Add product to cart                                                                    
                    $_SESSION['cart'][$product->id] = $product;                                                 

                    $this->render('products/show_product_view.twig', [
                        'menus'    =>  $this->showNavLinks(),
                        'session'  =>  $_SESSION,                        
                        'active'   =>  'catalog',
                        'message'  =>  'Product added to cart',
                        'product'  =>  $product,                            
                    ]);
                }
                else {
                    $this->render('products/show_product_view.twig', [
                        'menus'         =>  $this->showNavLinks(),
                        'session'       =>  $_SESSION,                        
                        'active'        =>  'catalog',
                        'error_message' =>  $this->validate->get_msg(),
                        'product'       =>  $product
                    ]);
                }
            }
        }

        public function remove($id = null) : void
        {
            unset($_SESSION['cart'][$id]);
            if(count($_SESSION['cart']) == 0) unset($_SESSION['cart']);                                                         
            header('Location: /cart/cart/index');            
        }
        
        public function update($id = null) : void
        {
            if($_SERVER['REQUEST_METHOD'] == "POST") {
                $fields = [
                    'product_id' => $id,
                    'quantity'   => $this->validate->test_input($_POST['qty']),
                ];

                if($this->validate->validate_form($fields)) $_SESSION['cart'][$id]->setQty($fields['quantity']);                   
            }

            header('Location: /cart/cart/index');
        }

        public function clear() : void
        {
            unset($_SESSION['cart']);
            header('Location: /cart/cart/index');
        }
    }    
?>