/**
 * Lógica del Asistente Virtual TorcoromaBot
 */

function toggleChatbot() {
    const windowEl = document.getElementById('torcoroma-bot-window');
    const inputEl = document.getElementById('chat-input');
    
    if (windowEl.classList.contains('d-none')) {
        windowEl.classList.remove('d-none');
        // Pequeña animación
        windowEl.style.animation = 'scaleIn 0.3s ease forwards';
        inputEl.focus();
        scrollChatToBottom();
    } else {
        windowEl.classList.add('d-none');
    }
}

// Interceptar Enter o click en Send
function enviarMensajeChat(e) {
    e.preventDefault();
    const inputEl = document.getElementById('chat-input');
    const text = inputEl.value.trim();
    
    if (!text) return;

    // Pintar mensaje del usuario
    agregarMensajeUI(text, 'user');
    inputEl.value = '';

    // Pintar "Escribiendo..."
    const typingId = agregarTypingIndicator();

    // Enviar al servidor
    fetch('../controllers/ChatController.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: text })
    })
    .then(r => {
        if (!r.ok) throw new Error('Error en el servidor: ' + r.status);
        return r.json();
    })
    .then(data => {
        // Remover el typing
        removerTypingIndicator(typingId);
        
        if (data.status === 'success') {
            agregarMensajeUI(data.reply, 'bot');
        } else {
            console.error('Error lógico:', data.error || data.reply);
            agregarMensajeUI('Ocurrió un error al procesar tu mensaje. Intenta de nuevo.', 'bot');
        }
    })
    .catch(err => {
        console.error('Error de red/fetch:', err);
        removerTypingIndicator(typingId);
        agregarMensajeUI('Ocurrió un error de conexión con el asistente.', 'bot');
    });
}

function agregarMensajeUI(htmlText, sender) {
    const box = document.getElementById('chat-messages');
    
    const wrapper = document.createElement('div');
    wrapper.className = 'd-flex mb-3 ' + (sender === 'user' ? 'justify-content-end' : '');

    const bubble = document.createElement('div');
    bubble.className = 'p-3 shadow-sm ' + (sender === 'user' ? 'text-white' : '');
    
    if (sender === 'user') {
        bubble.style.background = 'linear-gradient(135deg, var(--primary) 0%, #3b82f6 100%)';
        bubble.style.borderTopLeftRadius = '16px';
        bubble.style.borderBottomLeftRadius = '16px';
        bubble.style.borderTopRightRadius = '16px';
        bubble.style.borderBottomRightRadius = '4px';
        bubble.style.fontSize = '0.95rem';
        bubble.style.maxWidth = '85%';
        bubble.textContent = htmlText; // Plain text
    } else {
        bubble.style.background = 'var(--card-bg)';
        bubble.style.color = 'var(--text)';
        bubble.style.borderTopLeftRadius = '16px';
        bubble.style.borderBottomRightRadius = '16px';
        bubble.style.borderTopRightRadius = '16px';
        bubble.style.borderBottomLeftRadius = '4px';
        bubble.style.fontSize = '0.95rem';
        bubble.style.maxWidth = '90%';
        bubble.innerHTML = htmlText; // Allow parsed HTML like bold tags
    }

    wrapper.appendChild(bubble);
    box.appendChild(wrapper);
    scrollChatToBottom();
}

function agregarTypingIndicator() {
    const id = 'typing-' + Date.now();
    const box = document.getElementById('chat-messages');
    
    const wrapper = document.createElement('div');
    wrapper.id = id;
    wrapper.className = 'd-flex mb-3';
    
    const bubble = document.createElement('div');
    bubble.className = 'p-3 shadow-sm d-flex align-items-center gap-1';
    bubble.style.background = 'var(--card-bg)';
    bubble.style.borderTopLeftRadius = '16px';
    bubble.style.borderBottomRightRadius = '16px';
    bubble.style.borderTopRightRadius = '16px';
    bubble.style.borderBottomLeftRadius = '4px';
    
    bubble.innerHTML = `
        <div class="spinner-grow spinner-grow-sm text-primary" style="width: 0.5rem; height: 0.5rem;" role="status"></div>
        <div class="spinner-grow spinner-grow-sm text-primary" style="width: 0.5rem; height: 0.5rem; animation-delay: 0.1s" role="status"></div>
        <div class="spinner-grow spinner-grow-sm text-primary" style="width: 0.5rem; height: 0.5rem; animation-delay: 0.2s" role="status"></div>
    `;

    wrapper.appendChild(bubble);
    box.appendChild(wrapper);
    scrollChatToBottom();
    return id;
}

function removerTypingIndicator(id) {
    const el = document.getElementById(id);
    if (el) el.remove();
}

function scrollChatToBottom() {
    const box = document.getElementById('chat-messages');
    box.scrollTop = box.scrollHeight;
}
