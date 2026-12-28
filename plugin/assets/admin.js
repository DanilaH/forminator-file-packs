/* global FILEPAFO */
(() => {
	'use strict';
	const app = document.getElementById('filepafo-app');
	if (!app || !document.getElementById('filepafo-selection')) return;
	const $ = id => document.getElementById(`filepafo-${id}`);
	const s = FILEPAFO.strings;
	const selected = new Set();
	const selectedRows = new Map();
	let retry = null, activeController = null, ready = false, periods = {}, downloading = false, currentPeriod = 'all';
 const help = app.querySelector('.filepafo-help');
 try { if (localStorage.getItem('filepafo.helpOpen') === '1') help.open = true; } catch (e) { /* Storage is optional. */ }
 help.addEventListener('toggle', () => { try { localStorage.setItem('filepafo.helpOpen', help.open ? '1' : '0'); } catch (e) { /* Storage is optional. */ } });
 window.addEventListener('beforeunload', e => { if (downloading) { e.preventDefault(); e.returnValue = ''; } });
	let page = 1, pages = 1, rows = [], preview = null, busy = false, filterDirty = false, allPeriod = false, totalRows = 0;
 let activeForm = '', loadedForms = false, appliedSearch = '', appliedAttachments = 'all', jobUncertain = false, storageAvailable = false;
 const context = FILEPAFO.context || {};
 const jobHeadingLabel = $('job-heading').textContent;
 let job = null, jobPage = 1, jobPages = 1, jobTimer = null, jobPolling = false, omissionPage = 1, omissionPages = 1;
	const node = (tag, text, cls) => { const el = document.createElement(tag); if (text !== undefined) el.textContent = text; if (cls) el.className = cls; return el; };
	function size(bytes) {
  const value = bytes < 1024 ? bytes : bytes < 1048576 ? bytes / 1024 : bytes / 1048576;
  const digits = bytes < 1024 ? 0 : bytes < 1048576 ? 1 : 2;
  const unit = bytes < 1024 ? s.bytesUnit : bytes < 1048576 ? s.kibUnit : s.mibUnit;
  let number;
  try { number = value.toLocaleString((FILEPAFO.locale || 'en_US').split('_').slice(0, 2).join('-'), {minimumFractionDigits: digits, maximumFractionDigits: digits, useGrouping: false}); }
  catch (error) { number = value.toFixed(digits); }
  return `${number} ${unit}`;
 }
	function message(text, error = false) {
  $('status').textContent = text; $('notification').hidden = !text;
  $('notification').classList.toggle('filepafo-error', error); $('status').setAttribute('role', error ? 'alert' : 'status');
  $('retry').hidden = !error || !retry;
  if (retry) $('retry').textContent = retry.label;
 }
 function clearRecovery() { retry = null; message(''); }
 function clearSelection() { allPeriod = false; selected.clear(); selectedRows.clear(); }
 function reviewSelection() {
  $('selected-list').replaceChildren();
  for (const id of [...selected].slice(0, 100)) {
   const row = selectedRows.get(id); const li = node('li', `#${id} · ${row?.display_date || row?.date || ''} · ${row?.summary || '—'} `);
   const remove = node('button', `${s.remove} #${id}`, 'button-link'); remove.type = 'button'; remove.disabled = busy || filterDirty;
   remove.addEventListener('click', () => { clearRecovery(); selected.delete(id); selectedRows.delete(id); $('rows').querySelectorAll('input').forEach(box => { if (box.dataset.entry === String(id)) box.checked = false; }); invalidate(); message(''); $('selected-review').querySelector('summary').focus(); });
   li.append(remove); $('selected-list').append(li);
  }
  $('selection-help').textContent = allPeriod ? s.allPeriod : selected.size > 100 ? s.reviewMore : selected.size ? '' : s.emptySelection;
  $('route-help').textContent = allPeriod || selected.size > FILEPAFO.maxEntries ? s.savedHint : s.quickHint;
 }

	function refreshButtons() {
		app.querySelectorAll('button,input,select').forEach(el => { el.disabled = busy; });
		$('cancel').hidden = !busy; $('cancel').disabled = !busy || !activeController;
  for (const [id, period] of [['reset-period', 'all'], ['week', 'week'], ['month', 'month']]) $(id).setAttribute('aria-pressed', String(currentPeriod === period));
  $('week').disabled = busy || !periods.week; $('month').disabled = busy || !periods.month;
		$('prev').disabled = busy || filterDirty || page <= 1; $('next').disabled = busy || filterDirty || page >= pages;
		$('preview-button').textContent = preview ? s.recheckSelection : allPeriod || selected.size > FILEPAFO.maxEntries ? s.savedCheck : s.quickCheck;
  $('preview-button').classList.toggle('button-primary', !preview);
  $('download').textContent = preview?.warnings.length ? s.downloadPartial : s.downloadFull;
  const savedRoute = allPeriod || selected.size > FILEPAFO.maxEntries;
  $('preview-button').disabled = busy || !ready || filterDirty || (!selected.size && !allPeriod) || activeJob() || (savedRoute && jobUncertain);
		$('download').disabled = busy || !ready || filterDirty || !preview || (preview.warnings.length > 0 && !$('partial').checked);
		$('all').disabled = busy || filterDirty || !rows.length || allPeriod;
  $('select-period').disabled = busy || filterDirty || !totalRows || activeJob() || jobUncertain;
  $('entry-filter').disabled = busy || filterDirty; $('entry-clear').disabled = busy;
  $('job-recover').hidden = !jobUncertain; $('job-recover').disabled = busy || jobPolling || !storageAvailable;
		$('rows').querySelectorAll('input').forEach(el => { el.disabled = busy || filterDirty || allPeriod; });
		$('all').checked = rows.length > 0 && (allPeriod || rows.every(row => selected.has(row.id)));
		$('all').indeterminate = rows.some(row => selected.has(row.id)) && !$('all').checked;
		$('count').textContent = `${s.selected} ${allPeriod ? totalRows : selected.size}`;
  $('count').dataset.count = String(allPeriod ? totalRows : selected.size);
  reviewSelection();
  $('job-start').disabled = busy || jobPolling || jobUncertain || job?.status !== 'review' || (job.warnings > 0 && !$('job-partial').checked);
  $('job-cancel').disabled = busy || jobPolling || jobUncertain; $('job-manifest').disabled = busy || jobPolling || jobUncertain;
  $('job-parts').querySelectorAll('button').forEach(el => { el.disabled = busy || jobPolling || jobUncertain; });
  $('job-omission-prev').disabled = busy || jobPolling || jobUncertain || omissionPage <= 1; $('job-omission-next').disabled = busy || jobPolling || jobUncertain || omissionPage >= omissionPages;
  $('job-prev').disabled = busy || jobPolling || jobUncertain || jobPage <= 1; $('job-next').disabled = busy || jobPolling || jobUncertain || jobPage >= jobPages;
	}
	function invalidate() { $('result').hidden = true; preview = null; $('preview').hidden = true; $('partial').checked = false; refreshButtons(); }
	async function request(action, extra = {}) {
  const controller = new AbortController(); activeController = controller;
  $('cancel').disabled = false;
  let timedOut = false;
  const timeout = setTimeout(() => { timedOut = true; controller.abort(); }, action === 'download' ? FILEPAFO.downloadTimeout : FILEPAFO.requestTimeout);
  const data = new URLSearchParams({ action: `filepafo_${action}`, nonce: FILEPAFO.nonce, ...extra });
  try {
   const response = await fetch(FILEPAFO.url, { method: 'POST', credentials: 'same-origin', body: data, signal: controller.signal });
   if (action === 'download' && response.ok && response.headers.get('Content-Type')?.includes('application/zip')) {
    const blob = await response.blob();
    const match = response.headers.get('Content-Disposition')?.match(/filename\*=UTF-8''([^;]+)/i);
    return {blob, name: match ? decodeURIComponent(match[1]) : `form-${$('form').value}-file-pack.zip`, warnings: Number(response.headers.get('X-FILEPAFO-Warnings') || 0)};
   }
   let result;
   try { result = await response.json(); } catch (e) { if (controller.signal.aborted) throw e; throw new Error(s.error); }
   if (!response.ok || !result.success) {
    if (result.data?.refresh) invalidate();
    const error = new Error(result.data?.message || s.error);
    error.reload = result.data?.code === 'session_expired' || response.status === 403; throw error;
   }
   return result.data;
  } catch (e) {
   if (controller.signal.aborted) throw new Error(timedOut ? s.timeout : s.cancelled);
   if (e instanceof TypeError) throw new Error(s.network);
   throw e;
  } finally { clearTimeout(timeout); activeController = null; }
 }
	async function operation(label, fn, recovery = null) {
		if (busy) return;
		retry = recovery; downloading = label === s.building; if (downloading) $('result').hidden = true; busy = true; app.setAttribute('aria-busy', 'true'); refreshButtons(); message(label);
		let failed = false;
  try { await fn(); } catch (e) { failed = true; if (e.reload) { retry = {label: s.reload, run: () => window.location.reload()}; invalidate(); }
   message(e.message, true); if (label === s.building) invalidate(); }
		finally { downloading = false; busy = false; app.setAttribute('aria-busy', 'false'); refreshButtons(); if (failed && label === s.building && !$('retry').hidden) $('retry').focus(); }
	}
 async function loadForms() {
  let initialSelect = false;
  await operation(s.loading, async () => {
   const requested = activeForm || (!loadedForms && !context.invalid && context.form ? String(context.form) : '');
   const data = await request('forms', {search: $('search').value, current_form: requested});
   ready = data.readiness.ready; storageAvailable = !!data.readiness.storage; periods = data.periods;
   if (!loadedForms && storageAvailable) { job = data.job; await renderJob(); scheduleJob(); }
   if (!storageAvailable) { clearTimeout(jobTimer); jobUncertain = true; }
   $('readiness').textContent = ready ? s.ready : s.notReady;
   $('requirements').replaceChildren(...data.readiness.messages.map(text => node('li', text)));
   $('environment').hidden = ready; $('environment-heading').textContent = s.unavailableTitle;
   $('environment').classList.toggle('filepafo-environment-error', !ready);
   if (!ready) invalidate();
   const match = data.forms.some(form => String(form.id) === requested);
   if (activeForm && !match) throw new Error(s.contextInvalid);
   $('form').replaceChildren(new Option(s.choose, ''));
   data.forms.forEach(form => $('form').add(new Option(`${form.title} (#${form.id})`, form.id)));
   const autoSelect = !loadedForms && !context.invalid && !requested && !$('search').value.trim() && data.forms.length === 1 && !data.truncated;
   if (!loadedForms && (match || autoSelect)) {
    activeForm = match ? requested : String(data.forms[0].id); initialSelect = true;
    if (match && context.entry) { $('entry-search').value = String(context.entry); appliedSearch = String(context.entry); }
   }
   $('form').value = activeForm;
   $('form-note').textContent = data.kept_current ? s.searchKept : data.truncated ? s.truncated : data.forms.length ? '' : $('search').value.trim() ? s.noForms : s.emptyForms;
   $('form-help').hidden = data.forms.length > 0;
   if (!loadedForms && context.invalid) message(s.contextInvalid, true); else message('');
   loadedForms = true;
  }, {label: s.retryLoad, run: loadForms});
  if (initialSelect) await loadEntries(1, false, '', appliedSearch, appliedAttachments, !!context.entry);
 }
	async function loadEntries(nextPage = 1, reset = false, preset = '', search = appliedSearch, attachments = appliedAttachments, contextSelect = false) {
		await operation(s.loading, async () => {
			const data = await request('entries', {form_id: activeForm, page: nextPage, from: $('from').value, to: $('to').value, period: preset, search, attachments});
   if (data.applied_period) { $('from').value = data.applied_period.from; $('to').value = data.applied_period.to; }
			if (reset) clearSelection();
   if (preset || reset || (!$('from').value && !$('to').value)) currentPeriod = preset || (!$('from').value && !$('to').value ? 'all' : 'custom');
   filterDirty = false; appliedSearch = search; appliedAttachments = attachments; $('entry-search').value = search; $('attachments').value = attachments;
   totalRows = data.period_total; if (!Number.isInteger(totalRows) || totalRows < 0) throw new Error(s.error);
   page = data.page; pages = data.pages; rows = data.entries; $('rows').replaceChildren();
   if (contextSelect) { const match = rows.find(row => String(row.id) === String(context.entry)); if (!match) throw new Error(s.contextInvalid); selected.add(match.id); selectedRows.set(match.id, match); }
			for (const row of rows) {
    if (selected.has(row.id)) selectedRows.set(row.id, row);
				const tr = node('tr'); const td = node('td'); const box = node('input'); box.type = 'checkbox'; box.dataset.entry = String(row.id); box.checked = allPeriod || selected.has(row.id); box.setAttribute('aria-label', `${s.selectEntry} #${row.id}`);
				box.addEventListener('change', () => {
					clearRecovery();
					if (box.checked) { selected.add(row.id); selectedRows.set(row.id, row); } else { selected.delete(row.id); selectedRows.delete(row.id); }
					invalidate();
				});
				const identity = node('td'); identity.id = `filepafo-entry-${row.id}`; box.setAttribute('aria-describedby', identity.id); identity.append(node('strong', row.summary || `#${row.id}`), node('small', `#${row.id} · ${row.display_date || row.date}`, 'filepafo-mobile-date'), node('small', `${s.uploadReferences}: ${row.attachment_count} · ${s.availableRefs}: ${row.attachment_available} · ${s.unavailableRefs}: ${row.attachment_unavailable}`, 'filepafo-mobile-files'));
    const referenceCell = node('td'); referenceCell.append(node('strong', String(row.attachment_count)), node('small', `${s.availableRefs}: ${row.attachment_available}`, 'filepafo-ref-detail'), node('small', `${s.unavailableRefs}: ${row.attachment_unavailable}`, 'filepafo-ref-detail')); referenceCell.setAttribute('aria-label', `${s.uploadReferences}: ${row.attachment_count}; ${s.availableRefs}: ${row.attachment_available}; ${s.unavailableRefs}: ${row.attachment_unavailable}`);
				td.append(box); tr.append(td, identity, referenceCell); $('rows').append(tr);
			}
			if (!rows.length) { const tr = node('tr'); const td = node('td', $('from').value || $('to').value || search || attachments !== 'all' ? s.noEntries : s.emptyEntries); td.colSpan = 3; tr.append(td); $('rows').append(tr); }
			$('page').textContent = `${s.page} ${page} ${s.of} ${pages} · ${s.total}: ${data.total}`;
   $('filter-note').textContent = s.filterScope + ` · ${s.submissions}: ${data.total} / ${totalRows}`;
			$('timezone').textContent = `${s.dateZone} ${data.timezone}`;
   $('applied-period').textContent = $('from').value || $('to').value ? `${$('from').value || '…'} — ${$('to').value || '…'} · ${data.timezone}` : '';
			$('selection').hidden = false; $('pagination').hidden = pages <= 1 && data.total === totalRows; clearRecovery(); if (contextSelect) message(s.contextSelected);
		}, {label: s.retryLoad, run: () => loadEntries(nextPage, reset, preset, search, attachments, contextSelect)});
	}
	$('check').addEventListener('click', loadForms);
 $('check-ready').addEventListener('click', loadForms);
 $('cancel').addEventListener('click', () => activeController?.abort());
 for (const id of ['week', 'month']) $(id).addEventListener('click', () => { clearRecovery(); filterDirty = true; invalidate(); loadEntries(1, true, id); });
	$('search-button').addEventListener('click', loadForms);
	$('search').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); loadForms(); } });
 $('form').addEventListener('change', () => {
  const chosen = $('form').value;
  if (chosen === activeForm) return;
  if ((selected.size || allPeriod) && !window.confirm(s.confirmFormSwitch)) { $('form').value = activeForm; return; }
  activeForm = chosen; clearRecovery(); filterDirty = false; clearSelection(); invalidate(); page = 1; $('selection').hidden = true; $('from').value = ''; $('to').value = '';
  appliedSearch = ''; appliedAttachments = 'all'; $('entry-search').value = ''; $('attachments').value = 'all';
  if (activeForm) loadEntries();
 });
 $('entry-filter').addEventListener('click', () => loadEntries(1, false, '', $('entry-search').value.trim(), $('attachments').value));
 $('entry-search').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); $('entry-filter').click(); } });
 $('entry-clear').addEventListener('click', () => { $('entry-search').value = ''; $('attachments').value = 'all'; if (filterDirty) { appliedSearch = ''; appliedAttachments = 'all'; message(s.listChanged); return; } loadEntries(1, false, '', '', 'all'); });
 $('filter').addEventListener('click', () => { clearRecovery(); filterDirty = true; invalidate(); loadEntries(1, true); });
 $('reset-period').addEventListener('click', () => { clearRecovery(); $('from').value = ''; $('to').value = ''; filterDirty = true; invalidate(); loadEntries(1, true); });
 ['from', 'to'].forEach(id => $(id).addEventListener('change', () => { clearRecovery(); filterDirty = true; invalidate(); message(s.listChanged); }));
 $('prev').addEventListener('click', () => loadEntries(page - 1)); $('next').addEventListener('click', () => loadEntries(page + 1));
 $('clear').addEventListener('click', () => { clearRecovery(); clearSelection(); $('rows').querySelectorAll('input').forEach(el => { el.checked = false; }); invalidate(); });
 $('all').addEventListener('change', () => {
		clearRecovery(); const checked = $('all').checked;
		rows.forEach(row => { if (checked) { selected.add(row.id); selectedRows.set(row.id, row); } else { selected.delete(row.id); selectedRows.delete(row.id); } });
		$('rows').querySelectorAll('input').forEach(el => { el.checked = checked; }); invalidate();
	});
 $('partial').addEventListener('change', refreshButtons);
 function showPreview() { if (allPeriod || selected.size > FILEPAFO.maxEntries) return beginJob(); if (!ready || filterDirty || !selected.size) { clearRecovery(); message(!ready ? s.notReady : filterDirty ? s.listChanged : s.emptySelection); return; } invalidate(); return operation(s.previewing, async () => {
		preview = await request('preview', { form_id: $('form').value, ids: JSON.stringify([...selected]) });
		$('totals').textContent = `${s.submissions}: ${preview.entries.length} · ${s.files}: ${preview.file_count} · ${size(preview.bytes)}${preview.warnings.length ? ` · ${s.warnings}: ${preview.warnings.length}` : ''}`;
		$('warnings').replaceChildren(); $('warnings').hidden = !preview.warnings.length;
		if (preview.warnings.length) {
			const ul = node('ul'); preview.warnings.forEach(w => { const li = node('li', `#${w.entry} · ${w.field}: ${w.reason}`); li.append(node('p', w.next_step, 'description')); ul.append(li); }); $('warnings').append(ul);
		}
		$('tree').replaceChildren();
		preview.entries.forEach(row => {
			const details = node('details'); details.append(node('summary', `#${row.id} · ${row.summary || row.date} · ${s.files}: ${row.files.length}`));
			const ul = node('ul'); ul.append(node('li', 'request.html'));
			row.files.forEach(file => ul.append(node('li', `${file.name} · ${size(file.size)}`)));
			if (!row.files.length) ul.append(node('li', s.noFiles)); details.append(ul); $('tree').append(details);
		});
  $('preview-heading').textContent = preview.warnings.length ? s.reviewMissing : s.reviewComplete;
  $('warning-help').hidden = !preview.warnings.length; $('partial').checked = false; $('partial-label').hidden = !preview.warnings.length; $('preview').hidden = false;
  message(''); $('preview').scrollIntoView({block: 'nearest'}); $('preview-heading').focus({preventScroll: true});
	}, {label: s.retryPreview, run: showPreview}); }
 $('preview-button').addEventListener('click', showPreview);
 $('retry').addEventListener('click', () => { if (retry) retry.run(); });
 $('download').addEventListener('click', () => operation(s.building, async () => {
		const response = await request('download', { form_id: $('form').value, ids: JSON.stringify([...selected]), fingerprint: preview.fingerprint, allow_partial: $('partial').checked ? '1' : '0' });
		const url = URL.createObjectURL(response.blob);
		const link = node('a'); link.href = url; link.download = response.name; document.body.append(link); link.click(); link.remove();
		setTimeout(() => URL.revokeObjectURL(url), 60000);
		const warnings = response.warnings;
		message(warnings ? `${s.incomplete} (${s.warnings}: ${warnings})` : s.complete);
  preview = null; $('preview').hidden = true; $('partial').checked = false;
  $('result-name').textContent = response.name; $('result-status').textContent = warnings ? s.incomplete : s.complete;
  $('result').hidden = false; $('result').scrollIntoView({block: 'start'}); $('result-heading').focus({preventScroll: true});
	}, {label: s.retryPreview, run: showPreview}));

 $('select-period').addEventListener('click', () => { clearRecovery(); selected.clear(); selectedRows.clear(); allPeriod = true; $('rows').querySelectorAll('input').forEach(box => { box.checked = true; }); invalidate(); });
 function activeJob() { return job && ['selecting', 'discovering', 'checking', 'review', 'building', 'restart_required', 'error'].includes(job.status); }
 async function jobRequest(action, extra = {}) {
  const controller = new AbortController(); const timer = setTimeout(() => controller.abort(), FILEPAFO.requestTimeout);
  try {
   const response = await fetch(FILEPAFO.url, {method: 'POST', credentials: 'same-origin', body: new URLSearchParams({action: `filepafo_job_${action}`, nonce: FILEPAFO.nonce, ...extra}), signal: controller.signal});
   const result = await response.json();
   if (!response.ok || !result.success) { const error = new Error(result.data?.message || s.error); error.reload = response.status === 403 || result.data?.code === 'session_expired'; throw error; }
   return result.data;
  } catch (error) { if (controller.signal.aborted) throw new Error(s.timeout); if (error instanceof TypeError) throw new Error(s.network); throw error; }
  finally { clearTimeout(timer); }
 }
 function uncertainJob(error) {
  clearTimeout(jobTimer); jobUncertain = true; retry = error?.reload ? {label: s.reload, run: () => window.location.reload()} : {label: s.recoveryLabel, run: recoverJob};
  message(s.recoveryRequired + (error?.message ? ' ' + error.message : ''), true); refreshButtons();
 }
 async function recoverJob() {
  if (busy || jobPolling || !storageAvailable) return;
  await operation(s.loading, async () => {
   const data = await jobRequest('latest'); job = data.job || null; jobPage = 1; omissionPage = 1; $('job-partial').checked = false;
   await renderJob(); jobUncertain = false; scheduleJob(); retry = null; message(job ? s.recoveryFound : s.recoveryNone); if (job) $('job-heading').focus({preventScroll: true});
  }, {label: s.recoveryLabel, run: recoverJob});
 }
 async function beginJob() {
  if (!ready || filterDirty || activeJob() || jobUncertain) return;
  if (job?.status === 'ready') { retry = null; message(s.predecessorReady, true); $('job-cancel').focus(); return; }
  invalidate(); jobPage = 1; const ids = [...selected], mode = allPeriod ? 'all' : 'manual', form = activeForm, from = $('from').value, to = $('to').value;
  await operation(s.previewing, async () => {
   try {
    job = await jobRequest('create', {form_id: form, mode, from, to, expected_count: mode === 'manual' ? ids.length : 0});
    await renderJob();
    if (mode === 'manual') {
     for (let i = 0; i < ids.length; i += 100) job = await jobRequest('append', {job: job.id, sequence: i / 100, ids: JSON.stringify(ids.slice(i, i + 100))});
     job = await jobRequest('finish', {job: job.id});
    }
    omissionPage = 1; $('job-omissions').open = false; await renderJob(); message(''); scheduleJob(); $('job-heading').focus({preventScroll: true}); $('job').scrollIntoView({block: 'nearest'});
   } catch (error) { uncertainJob(error); }
  });
  if (jobUncertain) $('job-recover').focus();
 }
 function scheduleJob() {
  clearTimeout(jobTimer);
  if (!jobUncertain && storageAvailable && job && ['discovering', 'checking', 'building', 'cancelled', 'expired'].includes(job.status) && !job.cleanup_done) jobTimer = setTimeout(pollJob, 1200);
 }
 async function pollJob() {
  if (!job || jobUncertain || jobPolling || busy || !storageAvailable) { scheduleJob(); return; }
  jobPolling = true;
  try { job = await jobRequest('status', {job: job.id}); await renderJob(); scheduleJob(); }
  catch (error) { clearTimeout(jobTimer); jobFailure(error, pollJob); refreshButtons(); }
  finally { jobPolling = false; refreshButtons(); }
 }
 async function renderJob() {
  $('job').hidden = !job; if (!job) { $('job-parts').replaceChildren(); $('job-batch').textContent = ''; $('job-manifest').hidden = true; return; }
  $('job-heading').textContent = `${jobHeadingLabel} · ${job.form_title || '#' + job.form}`;
  const labels = {discovering: s.discovering, selecting: s.selectingJob, restart_required: s.restartRequired, checking: s.checking, review: s.review, building: s.buildingJob, ready: job.warnings ? s.readyPartialJob : s.readyJob, cancelled: s.cancelledJob, expired: s.expiredJob, error: job.error};
  $('job-totals').hidden = ['discovering', 'selecting'].includes(job.status);
  const processed = job.status === 'building' || job.status === 'ready' ? job.built : job.checked;
  $('job-status').textContent = `${labels[job.status] || s.error}${job.status === 'selecting' ? ` · ${s.selected} ${job.total} ${s.of} ${job.expected_count || '—'} · ${s.savedChunks}: ${job.next_sequence || 0}` : job.total ? job.status === 'discovering' ? ` · ${s.submissions}: ${job.total}` : ` · ${s.processed}: ${processed} ${s.of} ${job.total}` : ''}`;
  $('job-batch').textContent = job.batch_id && job.batch_created_at ? `${s.batchId}: ${job.batch_id} · ${s.batchCreated}: ${batchDate(job.batch_created_at)}` : '';
  if (Date.now() / 1000 - job.updated > 120 && activeJob()) $('job-status').textContent += ` · ${s.jobDelay}`;
  $('job-totals').textContent = `${job.from || job.to ? (job.from || '…') + ' — ' + (job.to || '…') : s.allDates} · ${s.submissions}: ${job.total} · ${s.files}: ${job.files} · ${size(job.bytes)}${job.warnings ? ` · ${s.warnings}: ${job.warnings}` : ''}`;
  $('job-review').hidden = true; $('job-result').hidden = true;
  $('job-background').hidden = ['ready','restart_required'].includes(job.status); $('job-resume').hidden = ['ready','restart_required','selecting'].includes(job.status);
  $('job-cancel').textContent = job.status === 'ready' ? s.deleteArchives : s.cancelTask;
  $('job-omissions').hidden = job.status !== 'ready' || !job.warnings;
  $('job-cancel').hidden = ['cancelled', 'expired'].includes(job.status);
  $('job-partial-label').hidden = !job.warnings; $('job').classList.toggle('filepafo-job-incomplete', job.warnings > 0);
  $('job-parts').replaceChildren(); $('job-review-list').replaceChildren(); $('job-pager').hidden = true; $('job-expiry').textContent = '';
  $('job-manifest').hidden = job.status !== 'ready' || !job.manifest_available; $('job-manifest-note').hidden = job.status !== 'ready' || !job.legacy; $('job-manifest-note').textContent = job.legacy ? s.manifestUnavailable : '';
  if (['review', 'ready'].includes(job.status)) {
   const id = job.id, status = job.status, requestedPage = jobPage;
   const data = await jobRequest(status === 'ready' ? 'parts' : 'review', {job: id, page: requestedPage});
   if (job?.id !== id || job.status !== status || jobPage !== requestedPage) return;
   jobPages = data.pages;
   $('job-review-note').hidden = !data.warnings_only; $('job-review-note').textContent = data.warnings_only ? s.warningReview : '';
   $('job-pager').hidden = jobPages <= 1; $('job-page').textContent = `${s.page} ${jobPage} ${s.of} ${jobPages}`;
   if (job.status === 'review') for (const row of data.rows) {
    const li = node('li', `#${row.id} · ${row.summary}${row.files !== undefined ? ` · ${s.files}: ${row.files} · ${size(row.bytes)}` : ''}`);
    for (const warning of row.warnings) { li.append(node('p', `${warning.field}: ${warning.reason}`, 'description')); if (warning.next_step) li.append(node('p', warning.next_step, 'description')); }
    $('job-review-list').append(li);
   }
   else {
    $('job-expiry').textContent = `${s.expires} ${expiryDate(job.expires)}`;
    for (const part of data.rows) {
     const li = node('li', undefined, 'filepafo-archive-part');
     const button = node('button', part.warnings ? s.downloadWithOmissions : s.downloadFull, 'button button-primary'); button.type = 'button';
     button.setAttribute('aria-label', `${button.textContent} · ${s.part} ${part.number + 1} ${s.of} ${job.parts}`);
     button.addEventListener('click', () => downloadPart(part.number));
     const details = node('details'); details.append(node('summary', s.fileDetails), node('p', part.name, 'description')); if (part.sha256) details.append(node('p', `SHA-256: ${part.sha256}`, 'description filepafo-hash'));
     li.append(node('strong', `${s.part} ${part.number + 1} ${s.of} ${job.parts}`), node('p', `${s.submissions}: ${part.submissions} · ${s.files}: ${part.files} · ${size(part.size)}${part.warnings ? ` · ${s.omissions}: ${part.warnings}` : ''}`, 'description'), button, details); $('job-parts').append(li);
    }
   }
  }
  if (job.status === 'ready' && job.warnings && $('job-omissions').open) await loadOmissions();
  $('job-review').hidden = job.status !== 'review'; $('job-result').hidden = job.status !== 'ready';
  refreshButtons();
 }
 function batchDate(timestamp) { const date = typeof timestamp === 'number' || /^\d+$/.test(String(timestamp)) ? new Date(Number(timestamp) * 1000) : new Date(timestamp); return Number.isFinite(date.getTime()) ? date.toISOString().slice(0, 19).replace('T', ' ') + ' UTC' : '—'; }
 function expiryDate(timestamp) { const date = typeof timestamp === 'number' || /^\d+$/.test(String(timestamp)) ? new Date(Number(timestamp) * 1000) : new Date(timestamp); if (!Number.isFinite(date.getTime())) return '—'; try { return date.toLocaleString((FILEPAFO.locale || 'en_US').split('_').slice(0, 2).join('-')); } catch (error) { return date.toISOString().slice(0, 16).replace('T', ' ') + ' UTC'; } }
 function jobFailure(error, again) { retry = error.reload ? {label: s.reload, run: () => window.location.reload()} : {label: s.retryLoad, run: again}; message(error.message, true); }
 async function jobCommand(command) {
  if (!job || jobPolling || busy || jobUncertain) return;
  const id = job.id;
  clearTimeout(jobTimer); jobPolling = true; refreshButtons();
  try { job = await jobRequest(command, {job: id, allow_partial: $('job-partial').checked ? '1' : '0', ...(command === 'delete' ? {confirm_id: id} : {})}); jobPage = 1; $('job-partial').checked = false; await renderJob(); message(''); scheduleJob(); }
  catch (error) { uncertainJob(error); }
  finally { jobPolling = false; refreshButtons(); }
 }
 function submitJobFile(action, id, extra = {}) {
   let frame = document.getElementById('filepafo-download-frame');
   if (!frame) {
    frame = node('iframe'); frame.id = 'filepafo-download-frame'; frame.name = 'filepafo-download-frame'; frame.hidden = true; frame.title = s.downloadFull;
    frame.addEventListener('load', () => { try { const text = frame.contentDocument.body.textContent; if (text.startsWith('{')) { const result = JSON.parse(text); if (!result.success) message(result.data?.message || s.error, true); } } catch (error) { /* Download responses do not expose a document. */ } });
    document.body.append(frame);
   }
   const form = node('form'); form.method = 'POST'; form.action = FILEPAFO.url; form.target = frame.name;
   for (const [name, value] of Object.entries({action: `filepafo_job_${action}`, nonce: FILEPAFO.nonce, job: id, ...extra})) { const input = node('input'); input.type = 'hidden'; input.name = name; input.value = String(value); form.append(input); }
   document.body.append(form); form.submit(); form.remove();
 }
 async function downloadPart(number) {
  if (!job || jobUncertain || job.status !== 'ready') return;
  const id = job.id;
  try {
   const current = await jobRequest('parts', {job: id, page: Math.floor(number / 10) + 1});
   if (job?.id !== id || job.status !== 'ready' || jobUncertain || !current.rows.some(row => row.number === number)) throw new Error(s.expiredJob);
   submitJobFile('file', id, {page: number + 1}); message(s.downloadStarted);
  } catch (error) { jobFailure(error, recoverJob); }
 }
 $('job-manifest').addEventListener('click', () => { if (job?.status === 'ready' && job.manifest_available && !jobUncertain) { submitJobFile('manifest', job.id); message(s.manifestRequested); } });
 $('job-recover').addEventListener('click', recoverJob);
 $('job-start').addEventListener('click', () => jobCommand('start'));
 $('job-cancel').addEventListener('click', () => { if (window.confirm(job?.status === 'ready' ? s.confirmDeleteArchives : s.confirmCancelTask)) jobCommand(job?.status === 'ready' ? 'delete' : 'cancel'); });
 async function loadOmissions() {
  if (job?.status !== 'ready' || jobUncertain) return;
  const id = job.id, requestedPage = omissionPage;
  const data = await jobRequest('review', {job: id, page: requestedPage});
  if (job?.id !== id || job.status !== 'ready' || omissionPage !== requestedPage || jobUncertain) return;
  omissionPages = data.pages;
  $('job-omission-list').replaceChildren();
  for (const row of data.rows) for (const warning of row.warnings) {
   const li = node('li', `#${row.id} · ${warning.field}: ${warning.reason}`);
   $('job-omission-list').append(li);
  }
  $('job-omission-note').textContent = s.archiveWarnings;
  $('job-omission-pager').hidden = !data.warnings_only || omissionPages <= 1;
  $('job-omission-page').textContent = `${s.page} ${omissionPage} ${s.of} ${omissionPages}`;
  $('job-omission-prev').disabled = omissionPage <= 1; $('job-omission-next').disabled = omissionPage >= omissionPages;
 }
 $('job-omissions').addEventListener('toggle', () => { if ($('job-omissions').open && job?.status === 'ready') loadOmissions().catch(error => jobFailure(error, loadOmissions)); });
 for (const [id, delta] of [['job-omission-prev', -1], ['job-omission-next', 1]]) $(id).addEventListener('click', async () => { if (busy || jobPolling || jobUncertain) return; jobPolling = true; refreshButtons(); omissionPage += delta; try { await loadOmissions(); } catch (error) { omissionPage -= delta; jobFailure(error, loadOmissions); } finally { jobPolling = false; refreshButtons(); } });
 $('job-resume').addEventListener('click', pollJob);
 $('job-partial').addEventListener('change', refreshButtons);
 for (const [id, delta] of [['job-prev', -1], ['job-next', 1]]) $(id).addEventListener('click', async () => { if (busy || jobPolling || jobUncertain) return; jobPolling = true; refreshButtons(); jobPage += delta; try { await renderJob(); } catch (error) { jobPage -= delta; jobFailure(error, renderJob); } finally { jobPolling = false; refreshButtons(); } });
 refreshButtons(); loadForms();
})();
