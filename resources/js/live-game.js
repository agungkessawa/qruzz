import $ from 'jquery';

const phaseLabels = {
    lobby: 'Menunggu peserta',
    countdown: 'Pertanyaan segera dimulai',
    question: 'Pertanyaan sedang berlangsung',
    closed: 'Jawaban ditutup. Menunggu hasil.',
    revealed: 'Hasil ditampilkan',
    finished: 'Ruang selesai',
};

$('[data-live-game]').each(function () {
    const room = $(this);
    const role = room.attr('data-live-game');
    const stateUrl = room.attr('data-state-url');
    let state = JSON.parse(room.attr('data-initial-state'));
    let clock = { serverTime: state.server_now, sampledAt: performance.now() };
    let pendingQuestion = null;
    let pollTimer;
    let polling = false;
    let sessionLost = false;
    let confirmedAnswer = state.answer ?? null;
    let answerError = '';
    let hostListKey = null;
    let leaderboardKey = null;

    const find = (selector) => room.find(selector);

    function text(selector, value) {
        const element = find(selector);
        if (element.text() !== String(value)) {
            element.text(value);
        }
    }

    function serverNow() {
        return clock.serverTime + performance.now() - clock.sampledAt;
    }

    function currentPhase(now) {
        if (state.phase === 'countdown' && now >= state.starts_at) {
            return now >= state.ends_at ? 'closed' : 'question';
        }

        if (state.phase === 'question' && now >= state.ends_at) {
            return 'closed';
        }

        return state.phase;
    }

    function renderHost(phase) {
        text('[data-joined]', state.joined);
        text('[data-answered]', state.answered);

        const hasNext = state.question_number < state.question_count;
        const actions = {
            start: phase === 'lobby' && state.joined > 0,
            close: phase === 'question',
            reveal: phase === 'closed',
            next: phase === 'revealed' && hasNext,
            finish: phase === 'lobby' || (phase === 'revealed' && !hasNext),
        };

        for (const [action, visible] of Object.entries(actions)) {
            const form = find('[data-host-action="' + action + '"]');
            form.prop('hidden', !visible);
            form.find('[name="question_number"]').val(state.question_number);
        }

        const listKey = JSON.stringify([phase, state.players]);
        if (listKey === hostListKey) {
            return;
        }

        hostListKey = listKey;
        const list = find('[data-host-players]').empty();
        const template = find('[data-host-player-template]')[0];
        find('[data-empty-players]').prop('hidden', state.players.length !== 0);

        for (const player of state.players) {
            const row = $(template.content.firstElementChild.cloneNode(true));
            row.find('[data-player-name]').text(player.name);
            const playerStatus = player.released ? 'Menunggu perangkat baru' : player.answered ? 'Sudah menjawab' : 'Belum menjawab';
            row.find('[data-player-info]').text(player.nim + ' · ' + playerStatus);

            const form = row.find('[data-participant-form]');
            const remove = phase === 'lobby';
            form.prop('hidden', phase === 'finished' || (!remove && player.released));
            form.attr('action', room.attr('data-participant-url').replace('__participant__', String(player.id)));
            form.find('[name="action"]').val(remove ? 'remove' : 'release');
            form.find('button').text(remove ? 'Keluarkan' : 'Izinkan pindah perangkat');
            list.append(row);
        }
    }

    function renderProjector(phase) {
        const revealed = state.correct_option !== undefined;
        find('[data-lobby-panel]').prop('hidden', phase !== 'lobby');
        find('[data-question-panel]').prop('hidden', !revealed && phase !== 'question' && phase !== 'closed');
        find('[data-results-panel]').prop('hidden', !revealed);
        text('[data-joined]', state.joined ?? 0);

        if (!revealed) {
            return;
        }

        text('[data-correct-option]', state.correct_option);
        find('[data-projector-choice]').each(function () {
            const choice = $(this);
            choice.attr('aria-current', choice.attr('data-projector-choice') === state.correct_option ? 'true' : null);
        });

        const key = JSON.stringify(state.leaderboard);
        if (key === leaderboardKey) {
            return;
        }

        leaderboardKey = key;
        const board = find('[data-leaderboard]').empty();

        for (const player of state.leaderboard) {
            const row = $('<li>').addClass('flex items-center justify-between gap-4 py-2');
            $('<span>').text(player.rank + '. ' + player.name).appendTo(row);
            $('<strong>').addClass('tabular-nums').text(player.speed_score).appendTo(row);
            board.append(row);
        }
    }

    function renderPlayer(phase) {
        const canAnswer = phase === 'question' && !confirmedAnswer && !sessionLost;
        find('[data-answer-form]').prop('hidden', !canAnswer);
        find('[data-answer-choice]').prop('disabled', !canAnswer || pendingQuestion === state.question_number);
        const feedback = confirmedAnswer ? 'Jawaban ' + confirmedAnswer + ' tersimpan.' : answerError;
        find('[data-answer-feedback]').prop('hidden', !feedback);
        text('[data-answer-feedback]', feedback);

        const revealed = state.correct_option !== undefined;
        find('[data-results-panel]').prop('hidden', !revealed);
        if (revealed) {
            text('[data-correct-option]', state.correct_option);
            text('[data-personal-score]', state.speed_score);
        }
    }

    function render() {
        const now = serverNow();
        const phase = currentPhase(now);
        text('[data-question-progress]', 'Pertanyaan ' + state.question_number + ' dari ' + state.question_count);
        text('[data-game-status]', role === 'player' && phase === 'lobby' ? 'Menunggu host memulai' : phaseLabels[phase]);
        const deadline = phase === 'countdown' ? state.starts_at : phase === 'question' ? state.ends_at : null;
        find('[data-game-timer]').prop('hidden', deadline === null);
        if (deadline !== null) {
            text('[data-game-timer]', Math.max(0, Math.ceil((deadline - now) / 1000)) + ' dtk');
        }

        if (role === 'host') {
            renderHost(phase);
        } else if (role === 'projector') {
            renderProjector(phase);
        } else {
            renderPlayer(phase);
        }
    }

    function schedulePoll(delay) {
        window.clearTimeout(pollTimer);
        if (state.phase !== 'finished' && !sessionLost) {
            pollTimer = window.setTimeout(poll, delay);
        }
    }

    function poll() {
        if (polling || sessionLost || state.phase === 'finished') {
            return;
        }

        polling = true;
        const sentAt = performance.now();

        $.ajax({
            url: stateUrl,
            dataType: 'json',
            timeout: 6500,
            data: role === 'projector' ? { known_question: state.question_number } : undefined,
        }).done((next) => {
            const receivedAt = performance.now();
            clock = { serverTime: next.server_now + Math.min((receivedAt - sentAt) / 2, 250), sampledAt: receivedAt };

            if (next.question_number !== state.question_number) {
                confirmedAnswer = null;
                answerError = '';
            }

            if (role === 'projector' && next.question_html !== undefined) {
                find('[data-question-panel]').html(next.question_html);
            }

            state = next;
            confirmedAnswer = next.answer ?? confirmedAnswer;
            find('[data-connection-status]').prop('hidden', true);
            render();
        }).fail((response) => {
            sessionLost = role === 'player' && response.status === 404;
            find('[data-rejoin-link]').prop('hidden', !sessionLost);
            const message = sessionLost ? 'Sesi peserta berakhir. Masuk kembali melalui tautan ruang.' : 'Koneksi terputus. Menghubungkan kembali…';
            text('[data-connection-status]', message);
            find('[data-connection-status]').prop('hidden', false);
            render();
        }).always(() => {
            polling = false;
            schedulePoll(1650 + Math.floor(Math.random() * 400));
        });
    }

    find('[data-answer-form]').on('submit', function (event) {
        event.preventDefault();
        const choice = event.originalEvent?.submitter?.value;
        const questionNumber = state.question_number;

        if (!choice || pendingQuestion === questionNumber || confirmedAnswer || sessionLost || currentPhase(serverNow()) !== 'question') {
            return;
        }

        const form = $(this);
        pendingQuestion = questionNumber;
        answerError = '';
        render();

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            dataType: 'json',
            timeout: 6500,
            data: { choice, question_number: questionNumber, _token: form.find('[name="_token"]').val() },
        }).done((result) => {
            if (questionNumber === state.question_number) {
                confirmedAnswer = result.answer;
            }
        }).fail((response) => {
            if (questionNumber !== state.question_number) {
                return;
            }

            if (response.status === 404) {
                sessionLost = true;
                find('[data-rejoin-link]').prop('hidden', false);
            }
            answerError = response.responseJSON?.errors?.choice?.[0] ?? 'Jawaban belum terkonfirmasi. Coba kirim kembali.';
        }).always(() => {
            if (pendingQuestion === questionNumber) {
                pendingQuestion = null;
            }
            render();
            schedulePoll(0);
        });
    });

    render();
    window.setInterval(render, 200);
    schedulePoll(Math.floor(Math.random() * 400));
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            schedulePoll(0);
        }
    });
});
