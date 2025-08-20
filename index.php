<?php
require_once 'db_connect.php';

$stmt = $pdo->query('SELECT id_client, name FROM client');
$clients = $stmt->fetchAll();

$stmt = $pdo->query('SELECT MIN(start) as min_time, MAX(stop) as max_time FROM seanse');
$time_range = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мережевий трафік - Лабораторна робота</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f8f9fa;
        }
        h1 {
            color: #333;
            text-align: center;
            margin-bottom: 30px;
        }
        .container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }
        .form-block {
            background-color: white;
            padding: 15px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            flex-grow: 1;
            flex-basis: 300px;
        }
        form {
            margin: 0;
        }
        h2 {
            color: #333;
            margin-top: 0;
            font-size: 18px;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: normal;
        }
        select, input {
            width: 100%;
            padding: 8px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 3px;
            box-sizing: border-box;
        }
        button {
            background-color: #f1f1f1;
            color: #333;
            border: 1px solid #ddd;
            padding: 8px 12px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
        }
        button:hover {
            background-color: #e9e9e9;
        }
        #results {
            margin-top: 30px;
            background-color: white;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .loading {
            text-align: center;
            padding: 20px;
            color: #666;
        }
    </style>
</head>
<body>
    <h1>Система аналізу мережевого трафіку</h1>
    
    <div class="container">
        <div class="form-block">
            <h2>Сеанси роботи обраного клієнта</h2>
            <form id="clientSessionsForm">
                <label for="client_id">Виберіть клієнта:</label>
                <select name="client_id" id="client_id" required>
                    <?php foreach($clients as $client): ?>
                        <option value="<?= $client['id_client'] ?>"><?= $client['name'] ?> (ID: <?= $client['id_client'] ?>)</option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Показати сеанси</button>
            </form>
        </div>
        
        <div class="form-block">
            <h2>Сеанси у вказаний проміжок часу</h2>
            <form id="timeSessionsForm">
                <label for="start_time">Початковий час:</label>
                <input type="time" name="start_time" id="start_time" value="<?= $time_range['min_time'] ?>" required>
                
                <label for="end_time">Кінцевий час:</label>
                <input type="time" name="end_time" id="end_time" value="<?= $time_range['max_time'] ?>" required>
                
                <button type="submit">Показати сеанси</button>
            </form>
        </div>
        
        <div class="form-block">
            <h2>Клієнти з від'ємним балансом</h2>
            <form id="negativeBalanceForm">
                <p>Натисніть кнопку, щоб показати список клієнтів з від'ємним балансом рахунку.</p>
                <button type="submit">Показати клієнтів</button>
            </form>
        </div>
    </div>
    
    <div id="results"></div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('clientSessionsForm').addEventListener('submit', function(e) {
                e.preventDefault();
                const clientId = document.getElementById('client_id').value;
                document.getElementById('results').innerHTML = '<div class="loading">Завантаження...</div>';
                
                const xhr = new XMLHttpRequest();
                xhr.open('GET', 'ajax_client_sessions.php?client_id=' + clientId, true);
                xhr.onload = function() {
                    if (xhr.status === 200) {
                        document.getElementById('results').innerHTML = xhr.responseText;
                    } else {
                        document.getElementById('results').innerHTML = 'Сталася помилка при завантаженні даних.';
                    }
                };
                xhr.send();
            });
            
            document.getElementById('timeSessionsForm').addEventListener('submit', function(e) {
                e.preventDefault();
                const startTime = document.getElementById('start_time').value;
                const endTime = document.getElementById('end_time').value;
                document.getElementById('results').innerHTML = '<div class="loading">Завантаження...</div>';
                
                const xhr = new XMLHttpRequest();
                xhr.open('GET', 'ajax_time_sessions.php?start_time=' + startTime + '&end_time=' + endTime, true);
                xhr.onload = function() {
                    if (xhr.status === 200) {
                        const xmlDoc = xhr.responseXML;
                        const sessions = xmlDoc.getElementsByTagName('session');
                        
                        let output = `
                            <h2>Сеанси у вказаний проміжок часу</h2>
                            <div class="time-info">
                                Період: з <strong>${startTime}</strong> по <strong>${endTime}</strong>
                            </div>
                        `;
                        
                        if (sessions.length > 0) {
                            output += `
                                <table>
                                    <thead>
                                        <tr>
                                            <th>ID сеансу</th>
                                            <th>Клієнт</th>
                                            <th>Час початку</th>
                                            <th>Час завершення</th>
                                            <th>Вхідний трафік</th>
                                            <th>Вихідний трафік</th>
                                            <th>Загальний трафік</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                            `;
                            
                            for (let i = 0; i < sessions.length; i++) {
                                const session = sessions[i];
                                const id = session.getElementsByTagName('id_seanse')[0].textContent;
                                const clientName = session.getElementsByTagName('client_name')[0].textContent;
                                const clientId = session.getElementsByTagName('id_client')[0].textContent;
                                const start = session.getElementsByTagName('start')[0].textContent;
                                const stop = session.getElementsByTagName('stop')[0].textContent;
                                const inTraffic = parseInt(session.getElementsByTagName('in_traffic')[0].textContent);
                                const outTraffic = parseInt(session.getElementsByTagName('out_traffic')[0].textContent);
                                const totalTraffic = inTraffic + outTraffic;
                                
                                output += `
                                    <tr>
                                        <td>${id}</td>
                                        <td>${clientName} (ID: ${clientId})</td>
                                        <td>${start}</td>
                                        <td>${stop}</td>
                                        <td>${inTraffic}</td>
                                        <td>${outTraffic}</td>
                                        <td>${totalTraffic}</td>
                                    </tr>
                                `;
                            }
                            
                            output += `
                                    </tbody>
                                </table>
                            `;
                        } else {
                            output += '<div class="no-results">Немає сеансів у вказаному проміжку часу.</div>';
                        }
                        
                        document.getElementById('results').innerHTML = output;
                    } else {
                        document.getElementById('results').innerHTML = 'Сталася помилка при завантаженні даних.';
                    }
                };
                xhr.send();
            });
            
            document.getElementById('negativeBalanceForm').addEventListener('submit', function(e) {
                e.preventDefault();
                document.getElementById('results').innerHTML = '<div class="loading">Завантаження...</div>';
                
                fetch('ajax_negative_balance.php')
                    .then(response => response.json())
                    .then(data => {
                        let output = '<h2>Клієнти з від\'ємним балансом рахунку</h2>';
                        
                        if (data.length > 0) {
                            output += `
                                <table>
                                    <thead>
                                        <tr>
                                            <th>ID клієнта</th>
                                            <th>Ім'я</th>
                                            <th>Логін</th>
                                            <th>IP-адреса</th>
                                            <th>Баланс</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                            `;
                            
                            data.forEach(client => {
                                output += `
                                    <tr>
                                        <td>${client.id_client}</td>
                                        <td>${client.name}</td>
                                        <td>${client.login}</td>
                                        <td>${client.ip}</td>
                                        <td class="negative-balance">${client.balance}</td>
                                    </tr>
                                `;
                            });
                            
                            output += `
                                    </tbody>
                                </table>
                            `;
                        } else {
                            output += '<div class="no-results">Немає клієнтів з від\'ємним балансом.</div>';
                        }
                        
                        document.getElementById('results').innerHTML = output;
                    })
                    .catch(error => {
                        document.getElementById('results').innerHTML = 'Сталася помилка при завантаженні даних: ' + error;
                    });
            });
        });
    </script>
</body>
</html>