/**
 * タイマー: スペース（スマホは画面タップ）長押しで準備 → 離すとスタート、スペース（タップ）でストップ。記録は IndexedDB に保存。
 */

const DB_NAME = 'cube';
const STORE_NAME = 'times';
const HOLD_THRESHOLD_MS = 400;

const COLOR_INITIAL = '';
const COLOR_RED = '#e20017';
const COLOR_GREEN = '#13872d';

const DB_VERSION = 2;

function openDB() {
  return new Promise((resolve, reject) => {
    const req = indexedDB.open(DB_NAME, DB_VERSION);
    req.onerror = () => reject(req.error);
    req.onsuccess = () => resolve(req.result);
    req.onupgradeneeded = (e) => {
      const db = e.target.result;
      if (!db.objectStoreNames.contains(STORE_NAME)) {
        db.createObjectStore(STORE_NAME, { keyPath: 'id' });
      }
    };
  });
}

function saveRecord(recordWithoutId) {
  return openDB().then((db) => {
    return new Promise((resolve, reject) => {
      const tx = db.transaction(STORE_NAME, 'readwrite');
      const store = tx.objectStore(STORE_NAME);
      const getKeysReq = store.getAllKeys();
      getKeysReq.onerror = () => reject(getKeysReq.error);
      getKeysReq.onsuccess = () => {
        const keys = getKeysReq.result;
        const nextId = keys.length ? Math.max(...keys) + 1 : 1;
        const record = { ...recordWithoutId, id: nextId };
        const putReq = store.put(record);
        putReq.onerror = () => reject(putReq.error);
        putReq.onsuccess = () => resolve(record);
      };
    });
  });
}

function setTimerDisplayState(el, color) {
  if (!el) return;
  el.style.color = color || '';
}

function formatTime(msec) {
  const sec = msec / 1000;
  return sec.toFixed(2);
}

/**
 * @param {() => void} [onSaveComplete] ストップして保存完了後に呼ぶコールバック（例: スクランブル再取得）
 */
export function initTimer(onSaveComplete) {
  const timerEl = document.querySelector('.timer-display');
  const notationEl = document.querySelector('.scramble-notation');
  if (!timerEl) return;

  // ページ表示時に DB を開いて作成（DevTools で cube → times が表示されるようにする）
  openDB().then(
    (db) => db.close(),
    (err) => console.error('IndexedDB open error:', err)
  );

  let state = 'idle';
  let holdTimeoutId = null;
  let rafId = null;
  let startTime = 0;

  function resetDisplay() {
    state = 'idle';
    if (holdTimeoutId != null) {
      clearTimeout(holdTimeoutId);
      holdTimeoutId = null;
    }
    setTimerDisplayState(timerEl, COLOR_INITIAL);
    timerEl.textContent = '0.00';
  }

  function startStopwatch() {
    state = 'running';
    setTimerDisplayState(timerEl, COLOR_INITIAL);
    startTime = performance.now();
    function tick() {
      if (state !== 'running') return;
      const elapsed = performance.now() - startTime;
      timerEl.textContent = formatTime(elapsed);
      rafId = requestAnimationFrame(tick);
    }
    rafId = requestAnimationFrame(tick);
  }

  function stopStopwatch() {
    if (rafId != null) {
      cancelAnimationFrame(rafId);
      rafId = null;
    }
    const elapsedMs = Math.round(performance.now() - startTime);
    const notation = notationEl ? (notationEl.textContent || '').trim() : '';
    const record = {
      date: Math.floor(Date.now() / 1000),
      notation,
      time: elapsedMs,
    };
    saveRecord(record).then(
      (savedRecord) => {
        if (typeof onSaveComplete === 'function') onSaveComplete(savedRecord);
      },
      (err) => console.error('IndexedDB save error:', err)
    );
    timerEl.textContent = formatTime(elapsedMs);
    state = 'idle';
  }

  // 押下（スペース keydown / タッチ touchstart 共通）
  function press() {
    if (state === 'idle') {
      state = 'holding_red';
      setTimerDisplayState(timerEl, COLOR_RED);
      holdTimeoutId = setTimeout(() => {
        holdTimeoutId = null;
        state = 'holding_green';
        setTimerDisplayState(timerEl, COLOR_GREEN);
      }, HOLD_THRESHOLD_MS);
      return;
    }

    if (state === 'running') {
      stopStopwatch();
    }
  }

  // 解放（スペース keyup / タッチ touchend 共通）
  function release() {
    if (state === 'holding_red') {
      resetDisplay();
      return;
    }

    if (state === 'holding_green') {
      holdTimeoutId = null;
      startStopwatch();
    }
  }

  // 長押し準備中のキャンセル（スクロール等）
  function cancelHold() {
    if (state === 'holding_red' || state === 'holding_green') {
      resetDisplay();
    }
  }

  function onKeyDown(e) {
    if (e.code !== 'Space' || e.repeat) return;
    e.preventDefault();
    press();
  }

  function onKeyUp(e) {
    if (e.code !== 'Space' || e.repeat) return;
    e.preventDefault();
    release();
  }

  document.addEventListener('keydown', onKeyDown, { passive: false });
  document.addEventListener('keyup', onKeyUp, { passive: false });

  // --- スマホ: 画面タップ操作 ---
  // touch* イベントはタッチ端末でのみ発生するため、PC のマウスクリックには反応しない。
  const touchArea = document.querySelector('.top-page') || document.body;
  const INTERACTIVE_SELECTOR = 'a, button, input, select, textarea, label';
  const MOVE_CANCEL_PX = 10;
  let touchId = null;
  let touchStartX = 0;
  let touchStartY = 0;

  function findTouch(list) {
    for (let i = 0; i < list.length; i++) {
      if (list[i].identifier === touchId) return list[i];
    }
    return null;
  }

  touchArea.addEventListener(
    'touchstart',
    (e) => {
      if (touchId !== null) return; // 2本目以降の指は無視
      // 計測中は画面のどこをタップしても停止させる
      if (state === 'running') {
        e.preventDefault();
        press();
        return;
      }
      if (state !== 'idle') return;
      // ボタン等の操作は通常どおり
      if (e.target.closest(INTERACTIVE_SELECTOR)) return;

      const t = e.changedTouches[0];
      touchId = t.identifier;
      touchStartX = t.clientX;
      touchStartY = t.clientY;
      press();
    },
    { passive: false }
  );

  touchArea.addEventListener(
    'touchmove',
    (e) => {
      if (touchId === null) return;
      const t = findTouch(e.changedTouches);
      if (!t) return;
      // 指が動いたらスクロール操作とみなしてキャンセル
      if (
        Math.abs(t.clientX - touchStartX) > MOVE_CANCEL_PX ||
        Math.abs(t.clientY - touchStartY) > MOVE_CANCEL_PX
      ) {
        touchId = null;
        cancelHold();
      }
    },
    { passive: true }
  );

  touchArea.addEventListener(
    'touchend',
    (e) => {
      if (touchId === null || !findTouch(e.changedTouches)) return;
      touchId = null;
      e.preventDefault(); // 後続の擬似 click / ダブルタップズームを抑止
      release();
    },
    { passive: false }
  );

  touchArea.addEventListener('touchcancel', (e) => {
    if (touchId === null || !findTouch(e.changedTouches)) return;
    touchId = null;
    cancelHold();
  });
}
