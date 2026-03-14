<?php
/*
Ref: https://www.youtube.com/watch?v=FwWiOQdfngE
*/
require 'vendor/autoload.php';

use GraphQL\Type\Schema;
use GraphQL\Type\Definition\Type;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\GraphQL;

/*
|--------------------------------------------------------------------------
| DB Connection
|--------------------------------------------------------------------------
*/
$pdo = new PDO("mysql:host=localhost;dbname=test;charset=utf8","root","",[PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

/*
|--------------------------------------------------------------------------
| User Type
|--------------------------------------------------------------------------
*/
$userType = new ObjectType([
    'name' => 'User',
    'fields' => [
        'id'    => Type::int(),
        'name'  => Type::string(),
        'email' => Type::string(),
        'salary' => Type::int(),
    ],
]);

/*
|--------------------------------------------------------------------------
| QUERY (READ)
|--------------------------------------------------------------------------
*/
$queryType = new ObjectType([
    'name' => 'Query',
    'fields' => [

        // Get all users
        'users' => [
            'type' => Type::listOf($userType),
            'resolve' => function () use ($pdo) {
                $stmt = $pdo->query("SELECT * FROM users");
                return $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        ],

        // Get single user
        'user' => [
            'type' => $userType,
            'args' => [
                'id' => Type::nonNull(Type::int()),
            ],
            'resolve' => function ($root, $args) use ($pdo) {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
                $stmt->execute([':id' => $args['id']]);
                return $stmt->fetch(PDO::FETCH_ASSOC);
            }
        ],
    ],
]);

/*
|--------------------------------------------------------------------------
| MUTATION (CREATE, UPDATE, DELETE)
|--------------------------------------------------------------------------
*/
$mutationType = new ObjectType([
    'name' => 'Mutation',
    'fields' => [

        // CREATE
        'createUser' => [
            'type' => $userType,
            'args' => [
                'name'  => Type::nonNull(Type::string()),
                'email' => Type::nonNull(Type::string()),
            ],
            'resolve' => function ($root, $args) use ($pdo) {
                $stmt = $pdo->prepare(
                    "INSERT INTO users (name, email) VALUES (:name, :email)"
                );
                $stmt->execute([
                    ':name'  => $args['name'],
                    ':email' => $args['email'],
                ]);

                return [
                    'id'    => $pdo->lastInsertId(),
                    'name'  => $args['name'],
                    'email' => $args['email'],
                ];
            }
        ],

        // UPDATE
        'updateUser' => [
            'type' => $userType,
            'args' => [
                'id'    => Type::nonNull(Type::int()),
                'name'  => Type::string(),
                'email' => Type::string(),
            ],
            'resolve' => function ($root, $args) use ($pdo) {
                $stmt = $pdo->prepare(
                    "UPDATE users SET name = :name, email = :email WHERE id = :id"
                );
                $stmt->execute([
                    ':id'    => $args['id'],
                    ':name'  => $args['name'],
                    ':email' => $args['email'],
                ]);

                return $args;
            }
        ],

        // DELETE
        'deleteUser' => [
            'type' => Type::string(),
            'args' => [
                'id' => Type::nonNull(Type::int()),
            ],
            'resolve' => function ($root, $args) use ($pdo) {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
                $stmt->execute([':id' => $args['id']]);
                return "User deleted successfully";
            }
        ],
    ],
]);

/*
|--------------------------------------------------------------------------
| SCHEMA
|--------------------------------------------------------------------------
*/
$schema = new Schema([
    'query'    => $queryType,
    'mutation' => $mutationType,
]);

/*
|--------------------------------------------------------------------------
| EXECUTION
|--------------------------------------------------------------------------
*/
$input = json_decode(file_get_contents('php://input'), true);
$query = $input['query'] ?? null;

$result = GraphQL::executeQuery($schema, $query);
echo json_encode($result->toArray());


// in POSTMAN you need to write query like
// DELETE (POST method) 
/* {
  "query": "mutation { deleteUser(id:108) }"
} */

// UPDATE (POST method) 
/* {
  "query": "mutation { updateUser(id:1, name:\"Rahul\", email:\"rahul@test.com\") { id name email } }"
} */

// INSERT (POST method) 
/* {
  "query": "mutation { createUser(name:\"Amit\", email:\"amit@test.com\") { id name email } }"
} */


// Get single user (POST method) 
/* {
  "query": "{ user(id: 1) { id name email } }"
} */

// Get all users (POST method) 

/* {
  "query": "{ users { id name email } }"
} */
