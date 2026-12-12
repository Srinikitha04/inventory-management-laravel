<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    private function filePath()
    {
        return storage_path('app/private/products.json');
    }

    private function accessProducts($callback, $write = false)
    {
        $file = fopen($this->filePath(), 'c+');

        if (!$file) {
            abort(500, 'Unable to access inventory.');
        }

        try {
            if (!flock($file, $write ? LOCK_EX : LOCK_SH)) {
                abort(500, 'Unable to lock inventory.');
            }

            $content = stream_get_contents($file);

            $products = trim($content) === ''
                ? []
                : json_decode($content, true, 512, JSON_THROW_ON_ERROR);

            $result = $callback($products);

            if ($write) {
                $json = json_encode(
                    $products,
                    JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
                );

                rewind($file);
                ftruncate($file, 0);
                fwrite($file, $json);
                fflush($file);
            }

            return $result;

        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }
    }

    private function formatProducts($products)
    {
        usort($products, function ($a, $b) {
            return strcmp(
                $a['submitted_at'],
                $b['submitted_at']
            );
        });

        $grandTotal = 0;

        foreach ($products as &$product) {
            $product['total_value'] = round(
                $product['quantity'] * $product['price'],
                2
            );

            $grandTotal += $product['total_value'];
        }

        unset($product);

        return [
            'products' => $products,
            'grand_total' => round($grandTotal, 2)
        ];
    }

    public function index()
    {
        return view('inventory');
    }

    public function list()
    {
        return response()->json(
            $this->accessProducts(function ($products) {
                return $this->formatProducts($products);
            })
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_name' => 'required|string|max:150',
            'quantity' => 'required|integer|min:0|max:1000000',
            'price' => 'required|numeric|min:0|max:1000000|decimal:0,2'
        ]);

        $result = $this->accessProducts(
            function (&$products) use ($data) {
                $products[] = [
                    'id' => (string) Str::uuid(),
                    'product_name' => $data['product_name'],
                    'quantity' => (int) $data['quantity'],
                    'price' => round((float) $data['price'], 2),
                    'submitted_at' => now()->utc()->format(
                        'Y-m-d\TH:i:s.u\Z'
                    )
                ];

                return $this->formatProducts($products);
            },
            true
        );

        return response()->json($result, 201);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'product_name' => 'required|string|max:150',
            'quantity' => 'required|integer|min:0|max:1000000',
            'price' => 'required|numeric|min:0|max:1000000|decimal:0,2'
        ]);

        $result = $this->accessProducts(
            function (&$products) use ($data, $id) {
                foreach ($products as &$product) {
                    if ($product['id'] === $id) {
                        $product['product_name'] =
                            $data['product_name'];

                        $product['quantity'] =
                            (int) $data['quantity'];

                        $product['price'] =
                            round((float) $data['price'], 2);

                        return $this->formatProducts($products);
                    }
                }

                abort(404, 'Product not found.');
            },
            true
        );

        return response()->json($result);
    }
}
