<?php
require_once __DIR__ . '/config.php';

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            // Try MongoDB connection using MongoDB PHP extension
            $this->connection = new MongoDB\Driver\Manager(MONGO_URL);
        } catch (Exception $e) {
            throw new Exception('Database connection failed: ' . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    // Helper methods for common operations
    public function findOne($collection, $filter = []) {
        $query = new MongoDB\Driver\Query($filter, ['limit' => 1]);
        $cursor = $this->connection->executeQuery(MONGO_DB . '.' . $collection, $query);
        $result = current($cursor->toArray());
        return $result ?: null;
    }
    
    public function find($collection, $filter = [], $options = []) {
        $query = new MongoDB\Driver\Query($filter, $options);
        $cursor = $this->connection->executeQuery(MONGO_DB . '.' . $collection, $query);
        return $cursor->toArray();
    }
    
    public function insertOne($collection, $document) {
        $document['_id'] = new MongoDB\BSON\ObjectId();
        $document['created_at'] = new MongoDB\BSON\UTCDateTime();
        
        $bulk = new MongoDB\Driver\BulkWrite();
        $bulk->insert($document);
        $result = $this->connection->executeBulkWrite(MONGO_DB . '.' . $collection, $bulk);
        return $document['_id'];
    }
    
    public function updateOne($collection, $filter, $update) {
        $bulk = new MongoDB\Driver\BulkWrite();
        $bulk->update($filter, ['$set' => $update], ['multi' => false]);
        $result = $this->connection->executeBulkWrite(MONGO_DB . '.' . $collection, $bulk);
        return $result->getModifiedCount();
    }
    
    public function deleteOne($collection, $filter) {
        $bulk = new MongoDB\Driver\BulkWrite();
        $bulk->delete($filter, ['limit' => 1]);
        $result = $this->connection->executeBulkWrite(MONGO_DB . '.' . $collection, $bulk);
        return $result->getDeletedCount();
    }
}
