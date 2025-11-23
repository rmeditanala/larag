<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Frontend Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .message {
            padding: 10px;
            margin: 5px 0;
            border-radius: 8px;
            max-width: 70%;
        }
        .user-message {
            background: #007bff;
            color: white;
            margin-left: auto;
            text-align: right;
        }
        .assistant-message {
            background: #28a745;
            color: white;
            margin-right: auto;
        }
        .input-area {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .input-area input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        .input-area button {
            padding: 10px 20px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .input-area button:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        .messages {
            height: 400px;
            overflow-y: auto;
            border: 1px solid #ccc;
            padding: 10px;
            margin: 20px 0;
            background: #f9f9f9;
        }
        .debug {
            background: #f0f0f0;
            padding: 10px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 12px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <h1>Chat Frontend Test</h1>
    <p>Testing the exact API call that should work with your Laravel backend.</p>

    <div class="messages" id="messages">
        <div class="message assistant-message">
            Welcome! Try sending a message below.
        </div>
    </div>

    <div class="input-area">
        <input type="text" id="messageInput" placeholder="Type your message..." />
        <button onclick="sendMessage()" id="sendButton">Send</button>
    </div>

    <div class="debug" id="debug">
        Debug info will appear here...
    </div>

    <script>
        let messages = [
            {
                id: 1,
                role: 'assistant',
                content: 'Welcome! Try sending a message below.',
                created_at: new Date().toISOString()
            }
        ];

        function updateMessages() {
            const messagesDiv = document.getElementById('messages');
            messagesDiv.innerHTML = '';

            messages.forEach(msg => {
                const div = document.createElement('div');
                div.className = `message ${msg.role}-message`;
                div.innerHTML = `
                    <small>${new Date(msg.created_at).toLocaleTimeString()}</small><br>
                    ${msg.content}
                `;
                messagesDiv.appendChild(div);
            });
        }

        async function sendMessage() {
            const input = document.getElementById('messageInput');
            const button = document.getElementById('sendButton');
            const debugDiv = document.getElementById('debug');

            const messageContent = input.value.trim();
            if (!messageContent) {
                debugDiv.innerHTML = '⚠️ Please enter a message';
                return;
            }

            const messageData = {
                content: messageContent,
                use_rag: true
            };

            button.disabled = true;
            button.textContent = 'Sending...';

            debugDiv.innerHTML = '🚀 Sending message...<br>';
            debugDiv.innerHTML += 'Data: ' + JSON.stringify(messageData, null, 2) + '<br>';
            debugDiv.innerHTML += 'URL: /api/chat/message/' + (window.testConversationId || 1) + '<br>';

            try {
                // Add user message immediately
                const tempUserMessage = {
                    id: Date.now(),
                    role: 'user',
                    content: messageContent,
                    created_at: new Date().toISOString()
                };
                messages.push(tempUserMessage);
                updateMessages();

                debugDiv.innerHTML += '✅ Added user message to UI (temporary)<br>';

                // Make API call
                const response = await fetch(`/chat/message/${window.testConversationId || 1}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify(messageData)
                });

                debugDiv.innerHTML += '📡 Response status: ' + response.status + '<br>';

                if (response.ok) {
                    const data = await response.json();
                    debugDiv.innerHTML += '✅ Response OK!<br>';
                    debugDiv.innerHTML += 'Response data: ' + JSON.stringify(data, null, 2).substring(0, 500) + '...<br>';

                    if (data.success) {
                        debugDiv.innerHTML += '✅ Backend returned success<br>';

                        // Replace temporary user message
                        const userIndex = messages.findIndex(m => m.id === tempUserMessage.id);
                        if (userIndex !== -1) {
                            messages[userIndex] = data.user_message;
                        }

                        // Add assistant message
                        messages.push(data.assistant_message);

                        updateMessages();

                        debugDiv.innerHTML += '✅ Messages updated in UI! Total: ' + messages.length + '<br>';

                        // Update conversation ID if this is a new conversation
                        if (data.conversation_id) {
                            window.testConversationId = data.conversation_id;
                            debugDiv.innerHTML += '🆔 New conversation ID: ' + data.conversation_id + '<br>';
                        }

                        // Clear input
                        input.value = '';

                        debugDiv.innerHTML += '✅ Input cleared, ready for next message<br>';

                    } else {
                        debugDiv.innerHTML += '❌ Backend returned error: ' + (data.error || 'Unknown error') + '<br>';
                    }
                } else {
                    debugDiv.innerHTML += '❌ HTTP Error: ' + response.statusText + ' (' + response.status + ')<br>';
                    debugDiv.innerHTML += 'Response: ' + await response.text() + '<br>';
                }

            } catch (error) {
                debugDiv.innerHTML = '❌ JavaScript Error: ' + error.message + '<br>';
                debugDiv.innerHTML += 'Stack: ' + error.stack + '<br>';

                // Remove the temporary user message on error
                const userIndex = messages.findIndex(m => m.id === tempUserMessage.id);
                if (userIndex !== -1) {
                    messages.splice(userIndex, 1);
                    updateMessages();
                    debugDiv.innerHTML += '❌ Removed temporary message<br>';
                }

                // Restore message content
                input.value = messageContent;
            } finally {
                button.disabled = false;
                button.textContent = 'Send';
            }
        }

        // Allow Enter key to send
        document.getElementById('messageInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                sendMessage();
            }
        });

        // Initialize
        updateMessages();
        debugDiv.innerHTML = '🎯 Frontend test ready! Type a message and click Send.';

        // Get CSRF token
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (csrfToken) {
            debugDiv.innerHTML += '🔐 CSRF Token found<br>';
        } else {
            debugDiv.innerHTML += '⚠️ No CSRF token found - might cause API issues<br>';
        }
    </script>
</body>
</html>