<?php

class db
{
    private $container;
    private $pdo;

    public function __construct(container $container)
    {
        $this->container = $container;    
        
        try 
        {
            $credentials = $this->container->credentials()->getDBCredentials();
            $servername = $credentials['servername'];
            $dbname = $credentials['dbname'];
            $username = $credentials['username'];
            $password = $credentials['password'];

            $this->pdo = new PDO("mysql:host=$servername;dbname=$dbname",$username,$password);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            error_log("PDO Connection Astablished", 0);
        }
        catch(PDOException $e)
        {
            throw new Exception("PDO Connection Error: ".$e->getMessage(), 1);
        }   
    }

    public function constructQuerry($querry)
    {
        try 
        {
            $this->pdo->exec($querry);
        }
        catch(PDOException $e)
        {
            throw new Exception("PDO Querry Error: ".$e->getMessage(), 1);
            return false;
        }  
        return true;
    }
    
    public function constructResultQuerry($querry)
    {
        try 
        {
            $stmt = $this->pdo->prepare($querry);
            $stmt->execute();
            $stmt->setFetchMode(PDO::FETCH_ASSOC);
            $result = $stmt->fetchAll();
        }
        catch(PDOException $e)
        {
            throw new Exception("PDO Querry Error: ".$e->getMessage(), 1);
            return false;
        }  
        return $result;
    }

    public function quote($string)
    {
        return $this->pdo->quote($string);
    }

    /**
     * Run a prepared SELECT and return all rows as associative arrays.
     */
    public function select(string $query, array $params = []): array
    {
        try
        {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        catch(PDOException $e)
        {
            throw new Exception("PDO Querry Error: ".$e->getMessage(), 1);
        }
    }

    /**
     * Run a prepared INSERT/UPDATE/DELETE. Returns true on success.
     */
    public function run(string $query, array $params = []): bool
    {
        try
        {
            $stmt = $this->pdo->prepare($query);
            return $stmt->execute($params);
        }
        catch(PDOException $e)
        {
            throw new Exception("PDO Querry Error: ".$e->getMessage(), 1);
        }
    }

    public function lastInsertId(): int
    {
        return (int)$this->pdo->lastInsertId();
    }
    
}
?>