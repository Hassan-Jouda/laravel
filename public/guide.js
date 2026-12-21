// The guide is a static file. User questions never leave this page.
(() => {
    const widget = document.querySelector('[data-help]');
    if (!widget) return;
    const panel = widget.querySelector('.help-window');
    const launch = widget.querySelector('.help-launch');
    const input = widget.querySelector('input');
    const replies = widget.querySelector('[data-replies]');
    const suggestions = widget.querySelector('[data-suggestions]');
    const body = widget.querySelector('.help-body');
    const links = JSON.parse(widget.dataset.links);
    const language = document.documentElement.lang;
    let loading;
    const copy = (ar, en) => language === 'ar' ? ar : en;
    const guide = () => loading ??= fetch('/sanad-guide.json?v=2', {credentials:'omit'})
        .then(response => {
            if (!response.ok) throw new Error();
            return response.json();
        }).catch(() => {
            loading = null;
            reply(copy('تعذر فتح الدليل. جرّب الأسئلة الشائعة أو أعد فتح المساعد.', 'Guide unavailable. Open the FAQ or reopen the assistant.'));
            return [];
        });
    const normalize = text => text.toLowerCase().normalize('NFKC')
        .replace(/[ً-ٰٟـ]/gu, '').replace(/[أإآٱ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي')
        .replace(/[^\p{L}\p{N}]+/gu, ' ').trim()
        .split(' ').map(word => word.replace(/^ال(?=.{3})/u, '').replace(/s$/, '')).join(' ');
    function rank(text, topics) {
        const words = new Set(text.split(' '));
        return topics.map(topic => {
            let score = 0;
            for (const phrase of topic.terms) {
                const tokens = normalize(phrase).split(' ');
                if (tokens.every(token => words.has(token))) score = Math.max(score, 5 * tokens.length);
            }
            for (const lang of ['ar','en']) {
                const title = normalize(topic[lang][0]);
                if (title === text) score += 100;
                if (score) score += title.split(' ').filter(token => words.has(token) && token.length > 3).length;
            }
            return {topic,score};
        }).filter(entry => entry.score > 0).sort((a,b) => b.score - a.score);
    }
    function reply(text, user = false, page = null) {
        const message = document.createElement('div');
        message.className = user ? 'help-question' : 'help-answer';
        message.dir = 'auto';
        message.textContent = text;
        if (page && links[page]) {
            const link = document.createElement('a');
            link.href = links[page];
            link.textContent = copy('فتح الصفحة', 'Open page');
            message.append(link);
        }
        replies.append(message);
        while (replies.children.length > 40) replies.firstElementChild.remove();
        body.scrollTop = body.scrollHeight;
    }
    function showSuggestions(topics) {
        suggestions.replaceChildren();
        for (const topic of topics.slice(0, 3)) {
            const button = document.createElement('button');
            button.className = 'button ghost small';
            button.type = 'button';
            button.textContent = topic[language][0];
            button.addEventListener('click', () => {
                reply(button.textContent, true);
                reply(topic[language][1], false, topic.route);
            });
            suggestions.append(button);
        }
    }
    function defaults(topics) {
        const picks = links.messages ? ['profile','messages','urgent','distribution','association.workspace'] : ['apply','track','associations.apply'];
        const current = widget.dataset.context || '';
        const page = current.startsWith('family.') ? 'camps' : current.split('.')[0];
        const focused = topics.find(t => t.context && t.route === page && links[page]);
        const error = document.querySelector('.field-invalid') && topics.find(t => t.context && t.route === 'faq');
        showSuggestions([...new Set([error,focused,...picks.filter(p => links[p]).map(p => topics.find(t => t.route === p))].filter(Boolean))]);
    }
    async function ask(event) {
        event.preventDefault();
        const question = input.value.trim();
        if (!question) return;
        input.value = '';
        if (/(?:\p{N}[\s-]*){6}|@|(?:REQ|HH|RC)-[A-Z\d]+/iu.test(question)) {
            reply(copy('لا ترسل أرقامًا شخصية أو رموزًا هنا. استخدم صفحة المتابعة لرمز الطلب.', 'Keep personal numbers and codes private. Enter application codes on the tracking page.'), false, 'track');
            return;
        }
        reply(question,true);
        const topics = await guide();
        if (!topics.length) return;
        const text = normalize(question);
        const matches = rank(text,topics);
        if (matches.length) {
            const best = matches[0].topic;
            const lang = /[ء-ي]/.test(question) ? 'ar' : 'en';
            if (matches.length > 1) showSuggestions(matches.slice(1).map(entry => entry.topic));
            else defaults(topics);
            reply(best[lang][1], false, best.route);
        } else {
            defaults(topics);
            const greeting = /^(مرحبا|اهلا|سلام|السلام عليكم|hello|hi|hey)$/.test(text);
            reply(greeting ? copy('أهلًا! كيف أساعدك في استخدام سند؟', 'Hello! What would you like to do in Sanad?') :
                copy('لم أجد جوابًا واضحًا في الدليل. جرّب وصف المهمة بكلمات أخرى أو اختر سؤالًا مقترحًا.', 'I couldn’t match that to the guide. Try other words or choose a suggested question.'),
                false, greeting ? null : 'faq');
        }
    }
    const Voice = window.SpeechRecognition;
    const voiceButton = widget.querySelector('[data-voice]');
    let recognition;
    if (voiceButton && Voice?.available && 'processLocally' in Voice.prototype) {
        const lang = copy('ar-PS','en-US');
        Voice.available({langs:[lang],processLocally:true}).then(status => {
            if (status !== 'available') return;
            voiceButton.hidden = false;
            voiceButton.onclick = () => {
                recognition = new Voice();
                recognition.lang = lang;
                recognition.processLocally = true;
                recognition.onresult = e => {
                    input.value = e.results[0][0].transcript.slice(0,220);
                    input.focus();
                };
                recognition.onend = () => { voiceButton.disabled = false; };
                recognition.onerror = () => { voiceButton.disabled = false; };
                recognition.start();
                voiceButton.disabled = true;
            };
        }).catch(() => {});
    }
    const close = () => {
        recognition?.abort();
        panel.hidden = true;
        launch.setAttribute('aria-expanded','false');
        launch.focus();
    };
    launch.addEventListener('click', async () => {
        if (!panel.hidden) return close();
        panel.hidden = false;
        launch.setAttribute('aria-expanded','true');
        input.focus();
        if (!suggestions.children.length) defaults(await guide());
    });
    widget.querySelector('[data-close]').addEventListener('click', close);
    widget.querySelector('[data-clear]').addEventListener('click', async () => {
        replies.replaceChildren();
        input.value = '';
        input.focus();
        defaults(await guide());
    });
    widget.querySelector('form').addEventListener('submit', ask);
    widget.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !panel.hidden) close();
    });
})();
