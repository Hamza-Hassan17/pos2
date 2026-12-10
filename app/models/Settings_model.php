<?php
 if (!defined('BASEPATH')) {
     exit('No direct script access allowed');
 }

class Settings_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function resetData($scope)
    {
        if (!in_array($scope, ['products', 'invoices', 'both'], true)) {
            return false;
        }

        $products = $scope !== 'invoices';
        $invoices = $scope !== 'products';
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        try {
            if (!$this->db->trans_begin()) {
                return false;
            }

            if ($invoices) {
                $this->db->where('sale_id IS NOT NULL', null, false)->delete('payments');
                $this->db->empty_table('sale_items');
                $this->db->empty_table('sales');
            }

            if ($products) {
                if (!$invoices) {
                    $saleItems = $this->db->dbprefix('sale_items');
                    $catalog = $this->db->dbprefix('products');
                    $this->db->query("UPDATE `{$saleItems}` AS line JOIN `{$catalog}` AS product ON product.id = line.product_id
                        SET line.product_code = COALESCE(line.product_code, LEFT(product.code, 50)),
                            line.product_name = COALESCE(line.product_name, LEFT(product.name, 50))
                        WHERE line.product_code IS NULL OR line.product_name IS NULL");
                }
                $productTables = ['suspended_items', 'suspended_sales', 'combo_items', 'product_store_qty'];
                if ($this->db->table_exists('product_customer_prices')) {
                    $productTables[] = 'product_customer_prices';
                }
                $productTables[] = 'products';
                foreach ($productTables as $table) {
                    $this->db->empty_table($table);
                }
            }

            if ($this->db->trans_status() && $this->db->trans_commit()) {
                return true;
            }
        } catch (Throwable $exception) {
            log_message('error', 'Data reset failed: ' . $exception->getMessage());
        } finally {
            $this->db->db_debug = $debug;
        }

        $this->db->trans_rollback();
        return false;
    }

    public function addPrinter($data = [])
    {
        if ($this->db->insert('printers', $data)) {
            return $this->db->insert_id();
        }
        return false;
    }

    public function addStore($data = [])
    {
        if ($this->db->insert('stores', $data)) {
            return $this->db->insert_id();
        }
        return false;
    }

    public function deletePrinter($id)
    {
        if ($this->db->delete('printers', ['id' => $id])) {
            return true;
        }
        return false;
    }

    public function deleteStore($id)
    {
        if ($this->db->delete('stores', ['id' => $id])) {
            return true;
        }
        return false;
    }

    public function getStoreByID($id)
    {
        $q = $this->db->get_where('stores', ['id' => $id], 1);
        if ($q->num_rows() > 0) {
            return $q->row();
        }
        return false;
    }

    public function updatePrinter($id, $data = [])
    {
        if ($this->db->update('printers', $data, ['id' => $id])) {
            return true;
        }
        return false;
    }

    public function updateSetting($data = [])
    {
        if ($this->db->update('settings', $data, ['setting_id' => 1])) {
            return true;
        }
        return false;
    }

    public function updateStore($id, $data = [])
    {
        if ($this->db->update('stores', $data, ['id' => $id])) {
            return true;
        }
        return false;
    }
}
