<?php
// src/views/pets/index.php

// Include necessary files
require_once '../../controllers/PetController.php';

$petController = new PetController();
$pets = $petController->index();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="/css/app.css" rel="stylesheet">
    <title>Lost and Found Pets</title>
</head>
<body>
    <div class="container mx-auto">
        <h1 class="text-2xl font-bold my-4">Lost and Found Pets</h1>
        <table class="min-w-full border-collapse border border-gray-200">
            <thead>
                <tr>
                    <th class="border border-gray-300 p-2">ID</th>
                    <th class="border border-gray-300 p-2">Name</th>
                    <th class="border border-gray-300 p-2">Type</th>
                    <th class="border border-gray-300 p-2">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pets as $pet): ?>
                <tr>
                    <td class="border border-gray-300 p-2"><?php echo $pet->id; ?></td>
                    <td class="border border-gray-300 p-2"><?php echo $pet->name; ?></td>
                    <td class="border border-gray-300 p-2"><?php echo $pet->type; ?></td>
                    <td class="border border-gray-300 p-2">
                        <a href="show.php?id=<?php echo $pet->id; ?>" class="text-blue-500">View</a>
                        <a href="edit.php?id=<?php echo $pet->id; ?>" class="text-yellow-500">Edit</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>