    public function index(): View
    {
      
        $transform_details = Transform_details::get();

        $productID=[]; 
        foreach ($transform_details as $value) {
            array_push($productID,$value->product_id);    
        }
        
        $products = Product::with(['stocks','stockDetails'=>function($q){
            return $q->where('type',6)->get();
        }])->whereIn('id',$productID)->get();

        
        foreach ($products as $item) {
            foreach ($item->stockDetails as $value) {
                $transform_detail = Transform_details::where('product_id',$value->product_id)->first();
            
                $product = Product::find($value->product_id);
                $stock_from = Stock::find($transform_detail->stock_id_from)->name;   
                $stock_to = Stock::find($transform_detail->stock_id_to)->name;   

                $value['stock_from'] = $stock_from;
                $value['stock_to'] = $stock_to;
        
            }
        }

        return view('stock.transform.index', compact('products'));
    }