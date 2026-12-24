<?php
if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Products_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    // public function add_products($data = [])
    // {
    //     if ($this->db->insert_batch('products', $data)) {
    //         return true;
    //     }
    //     return false;
    // }
    
    public function add_products($data, $product_store_qty_data = [])
    {
        $rows = [];
        foreach ($data as $index => $product) {
            $sq = isset($product_store_qty_data[$index]) ? $product_store_qty_data[$index] : [
                'store_id' => 1,
                'quantity' => 0,
                'price'    => isset($product['price']) ? $product['price'] : 0,
            ];
            $rows[] = [
                'product'  => $product,
                'store_id' => (int) $sq['store_id'],
                'quantity' => (float) $sq['quantity'],
                'price'    => (float) $sq['price'],
            ];
        }
        return $this->import_products($rows, 'skip', 'replace') !== false;
    }

    public function import_products($rows = [], $mode = 'skip', $qty_mode = 'replace', $customer_id = 0)
    {
        $customer_id = (int) $customer_id;
        if ($customer_id > 0) {
            $this->site->ensureCustomerPricesTable();
        }

        $this->db->trans_start();

        if ($mode === 'replace') {
            $this->db->empty_table('product_store_qty');
            $this->db->empty_table('combo_items');
            if ($this->db->table_exists('product_customer_prices')) {
                $this->db->empty_table('product_customer_prices');
            }
            $this->db->empty_table('products');
        }

        $added   = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $product  = $row['product'];
            $store_id = (int) $row['store_id'];
            $qty      = (float) $row['quantity'];
            $price    = (float) $row['price'];

            $existing = $this->getProductByCode($product['code']);

            if ($existing) {
                if ($mode === 'skip') {
                    $skipped++;
                    continue;
                }

                $update_data = [
                    'name'        => $product['name'],
                    'cost'        => $product['cost'],
                    'tax'         => $product['tax'],
                    'tax_method'  => isset($product['tax_method']) ? $product['tax_method'] : 0,
                    'category_id' => $product['category_id'],
                ];
                if ($customer_id <= 0) {
                    $update_data['price'] = $product['price'];
                }
                $this->db->update('products', $update_data, ['id' => $existing->id]);

                $sq_q = $this->db->get_where('product_store_qty', ['product_id' => $existing->id, 'store_id' => $store_id], 1);
                if ($sq_q->num_rows() > 0) {
                    $sq_row    = $sq_q->row();
                    $sq_update = [];
                    if ($customer_id <= 0) {
                        $sq_update['price'] = $price;
                    }
                    if ($qty_mode !== 'keep') {
                        $sq_update['quantity'] = ($qty_mode === 'add') ? ((float) $sq_row->quantity + $qty) : $qty;
                    }
                    if (!empty($sq_update)) {
                        $this->db->update(
                            'product_store_qty',
                            $sq_update,
                            ['product_id' => $existing->id, 'store_id' => $store_id]
                        );
                    }
                } else {
                    $this->db->insert('product_store_qty', [
                        'product_id' => $existing->id,
                        'store_id'   => $store_id,
                        'quantity'   => $qty,
                        'price'      => $customer_id <= 0 ? $price : (float) $existing->price,
                    ]);
                }

                if ($customer_id > 0) {
                    $this->upsertCustomerPrice($existing->id, $customer_id, $price);
                }

                $updated++;
            } else {
                $this->db->insert('products', $product);
                $product_id = $this->db->insert_id();
                $this->db->insert('product_store_qty', [
                    'product_id' => $product_id,
                    'store_id'   => $store_id,
                    'quantity'   => $qty,
                    'price'      => $price,
                ]);
                if ($customer_id > 0) {
                    $this->upsertCustomerPrice($product_id, $customer_id, $price);
                }
                $added++;
            }
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return false;
        }

        return [
            'added'   => $added,
            'updated' => $updated,
            'skipped' => $skipped,
        ];
    }

    public function upsertCustomerPrice($product_id, $customer_id, $price)
    {
        $product_id  = (int) $product_id;
        $customer_id = (int) $customer_id;
        if ($product_id <= 0 || $customer_id <= 0 || !is_numeric($price)) {
            return false;
        }
        $this->site->ensureCustomerPricesTable();
        $q = $this->db->get_where('product_customer_prices', ['product_id' => $product_id, 'customer_id' => $customer_id], 1);
        if ($q && $q->num_rows() > 0) {
            return $this->db->update('product_customer_prices', ['price' => $price], ['product_id' => $product_id, 'customer_id' => $customer_id]);
        }
        return $this->db->insert('product_customer_prices', [
            'product_id'  => $product_id,
            'customer_id' => $customer_id,
            'price'       => $price,
        ]);
    }


    public function addProduct($data, $store_quantities, $items = [], $customer_prices = [])
    {
        if ($this->db->insert('products', $data)) {
            $product_id = $this->db->insert_id();
            if (!empty($store_quantities)) {
                foreach ($store_quantities as $store_quantity) {
                    $store_quantity['product_id'] = $product_id;
                    $this->db->insert('product_store_qty', $store_quantity);
                }
            }
            if (!empty($items)) {
                foreach ($items as $item) {
                    $item['product_id'] = $product_id;
                    $this->db->insert('combo_items', $item);
                }
            }
            if (!empty($customer_prices)) {
                $this->setCustomerPrices($product_id, $customer_prices);
            }
            return true;
        }
        return false;
    }

    public function deleteProduct($id)
    {
        if ($this->db->delete('products', ['id' => $id])) {
            $this->db->delete('product_store_qty', ['product_id' => $id]);
            if ($this->db->table_exists('product_customer_prices')) {
                $this->db->delete('product_customer_prices', ['product_id' => $id]);
            }
            return true;
        }
        return false;
    }

    public function getCustomerPrices($product_id)
    {
        return $this->site->getProductCustomerPrices($product_id);
    }

    public function setCustomerPrices($product_id, $customer_prices = [])
    {
        $product_id = (int) $product_id;
        if ($product_id <= 0) {
            return false;
        }
        $this->site->ensureCustomerPricesTable();
        $this->db->delete('product_customer_prices', ['product_id' => $product_id]);
        foreach ((array) $customer_prices as $customer_id => $price) {
            $cid = (int) $customer_id;
            if ($cid > 0 && $price !== '' && $price !== null && is_numeric($price)) {
                $this->db->insert('product_customer_prices', [
                    'product_id'  => $product_id,
                    'customer_id' => $cid,
                    'price'       => $price,
                ]);
            }
        }
        return true;
    }

    public function fetch_products($limit, $start = null, $category_id = null)
    {
        $this->db->select('name, code, barcode_symbology, price')
        ->limit($limit, $start)->order_by('code', 'asc');
        if ($category_id) {
            $this->db->where('category_id', $category_id);
        }
        $q = $this->db->get('products');

        if ($q->num_rows() > 0) {
            foreach ($q->result() as $row) {
                $data[] = $row;
            }
            return $data;
        }
        return false;
    }

    public function getAllProducts()
    {
        $q = $this->db->get('products');
        if ($q->num_rows() > 0) {
            foreach (($q->result()) as $row) {
                $data[] = $row;
            }
            return $data;
        }
        return false;
    }

    public function getComboItemsByPID($product_id)
    {
        $this->db->select($this->db->dbprefix('products') . '.id as id, ' . $this->db->dbprefix('products') . '.code as code, ' . $this->db->dbprefix('combo_items') . '.quantity as qty, ' . $this->db->dbprefix('products') . '.name as name')
        ->join('products', 'products.code=combo_items.item_code', 'left')
        ->group_by('combo_items.id');
        $q = $this->db->get_where('combo_items', ['product_id' => $product_id]);
        if ($q->num_rows() > 0) {
            foreach (($q->result()) as $row) {
                $data[] = $row;
            }
            return $data;
        }
        return false;
    }

    public function getProductByCode($code)
    {
        $q = $this->db->get_where('products', ['code' => $code], 1);
        if ($q->num_rows() > 0) {
            return $q->row();
        }
        return false;
    }

    public function getProductNames($term, $limit = 10)
    {
        if ($this->db->dbdriver == 'sqlite3') {
            $this->db->where("type != 'combo' AND (name LIKE '%" . $term . "%' OR code LIKE '%" . $term . "%' OR  (name || ' (' || code || ')') LIKE '%" . $term . "%')");
        } else {
            $this->db->where("type != 'combo' AND (name LIKE '%" . $term . "%' OR code LIKE '%" . $term . "%' OR  concat(name, ' (', code, ')') LIKE '%" . $term . "%')");
        }
        $this->db->limit($limit);
        $q = $this->db->get('products');
        if ($q->num_rows() > 0) {
            foreach (($q->result()) as $row) {
                $data[] = $row;
            }
            return $data;
        }
        return false;
    }

    public function getStoreQuantity($product_id, $store_id = null)
    {
        if (!$store_id) {
            $store_id = $this->session->userdata('store_id') ? $this->session->userdata('store_id') : 1;
        }
        $q = $this->db->get_where('product_store_qty', ['product_id' => $product_id, 'store_id' => $store_id], 1);
        if ($q->num_rows() > 0) {
            return $q->row();
        }
        return false;
    }

    public function getStoresQuantity($product_id)
    {
        $q = $this->db->get_where('product_store_qty', ['product_id' => $product_id]);
        if ($q->num_rows() > 0) {
            foreach ($q->result() as $row) {
                $data[] = $row;
            }
            return $data;
        }
        return false;
    }

    public function products_count($category_id = null)
    {
        if ($category_id) {
            $this->db->where('category_id', $category_id);
            return $this->db->count_all_results('products');
        }
        return $this->db->count_all('products');
    }

    public function setStoreQuantity($data)
    {
        if ($this->getStoreQuantity($data['product_id'], $data['store_id'])) {
            $this->db->update('product_store_qty', ['quantity' => $data['quantity'], 'price' => $data['price']], ['product_id' => $data['product_id'], 'store_id' => $data['store_id']]);
        } else {
            $this->db->insert('product_store_qty', $data);
        }
    }

    public function updatePrice($data = [])
    {
        if ($this->db->update_batch('products', $data, 'code')) {
            return true;
        }
        return false;
    }

    public function updateProduct($id, $data = [], $store_quantities = [], $items = [], $photo = null, $customer_prices = null)
    {
        if ($photo) {
            $data['image'] = $photo;
        }
        if ($this->db->update('products', $data, ['id' => $id])) {
            if (!empty($store_quantities)) {
                foreach ($store_quantities as $store_quantity) {
                    $store_quantity['product_id'] = $id;
                    $this->setStoreQuantity($store_quantity);
                }
            }
            if (!empty($items)) {
                $this->db->delete('combo_items', ['product_id' => $id]);
                foreach ($items as $item) {
                    $item['product_id'] = $id;
                    $this->db->insert('combo_items', $item);
                }
            }
            if ($customer_prices !== null) {
                $this->setCustomerPrices($id, $customer_prices);
            }
            return true;
        }
        return false;
    }
}
