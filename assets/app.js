const app = document.getElementById('app');
let cur = null, tab = 'activity', busy = false, statsTab = 'summary', historyOpen = false;
const menuOpen = new Map();
let pendingConfirmation = null;
const confirmationDialog = document.getElementById('action-confirmation');
const confirmationContent = document.getElementById('confirm-content');
const eventDialog = document.getElementById('event-dialog');
const eventContent = document.getElementById('event-content');
const eventResultDialog = document.getElementById('event-result-dialog');
const eventResultContent = document.getElementById('event-result-content');
let activeEventKey = '', dismissedEventKey = '';
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const currencyFormat = new Intl.NumberFormat('en-US', {style:'currency', currency:'USD'});
const usd = n => currencyFormat.format(Number(n));
const money = n => usd(Number(n) / IDR_PER_USD);
const illnessNames = {'Demam Berdarah':'Dengue Fever','Tifus':'Typhoid','Hipertensi':'High Blood Pressure','Penyakit Jantung':'Heart Disease','Asma':'Asthma'};
const illnessName = value => illnessNames[value] || value;

const eventStatLabels = {
  health:'Health', happiness:'Happiness', smarts:'Smarts', looks:'Looks', fitness:'Fitness',
  stress:'Stress', discipline:'Discipline', karma:'Karma', reputation:'Reputation', addict:'Addiction',
  money:'Cash', bank:'Savings', deposit:'Time deposit', debt:'Debt', credit:'Credit score', networth:'Net worth'
};
const eventPersonalityLabels = {
  openness:'Openness', conscientiousness:'Conscientiousness', extraversion:'Extraversion',
  agreeableness:'Agreeableness', neuroticism:'Neuroticism'
};
const eventSkillLabels = {
  coding:'Coding', cooking:'Cooking', music:'Music', art:'Art',
  sport:'Sports', social:'Social', business:'Business', writing:'Writing'
};
const lowerIsBetter = new Set(['stress','addict','debt']);
const currencyChanges = new Set(['money','bank','deposit','debt','networth']);
const negativeTraits = new Set(['Careless','Stubborn','Anxious','Cunning','Addicted']);
const positiveTraits = new Set(['Creative','Disciplined','Kind','Calm','Genius','Attractive','Athletic','Generous','Famous']);

function eventChanges(before, after) {
  const changes = [];
  const addChange = (label, oldValue, newValue, key, currency = false) => {
    const delta = Number(newValue) - Number(oldValue);
    if (!Number.isFinite(delta) || delta === 0) return;
    const improved = lowerIsBetter.has(key) ? delta < 0 : delta > 0;
    const value = currency
      ? `${delta > 0 ? '+' : '-'}${usd(Math.abs(delta) / IDR_PER_USD)}`
      : `${delta > 0 ? '+' : ''}${delta}`;
    changes.push({label, value, tone:improved ? 'positive' : 'negative'});
  };

  for (const [key, label] of Object.entries(eventStatLabels)) {
    if (key in before && key in after) addChange(label, before[key], after[key], key, currencyChanges.has(key));
  }
  for (const [key, label] of Object.entries(eventPersonalityLabels)) {
    if (before.p?.[key] !== undefined && after.p?.[key] !== undefined) {
      addChange(`Personality: ${label}`, before.p[key], after.p[key], key);
    }
  }
  for (const [key, label] of Object.entries(eventSkillLabels)) {
    if (before.skills?.[key] !== undefined && after.skills?.[key] !== undefined) {
      addChange(`Skill: ${label}`, before.skills[key], after.skills[key], key);
    }
  }

  const previousTraits = new Set((before.traits || []).filter(trait => trait !== 'Still developing'));
  const currentTraits = new Set((after.traits || []).filter(trait => trait !== 'Still developing'));
  for (const trait of currentTraits) {
    if (!previousTraits.has(trait)) {
      const tone = negativeTraits.has(trait) ? 'negative' : (positiveTraits.has(trait) ? 'positive' : 'neutral');
      changes.push({label:'Trait', value:`+${trait}`, tone});
    }
  }
  for (const trait of previousTraits) {
    if (!currentTraits.has(trait)) {
      const tone = negativeTraits.has(trait) ? 'positive' : (positiveTraits.has(trait) ? 'negative' : 'neutral');
      changes.push({label:'Trait', value:`-${trait}`, tone});
    }
  }
  for (const hobby of after.hobbies || []) {
    if (!(before.hobbies || []).includes(hobby)) changes.push({label:'Hobby', value:`+${hobby}`, tone:'positive'});
  }
  for (const hobby of before.hobbies || []) {
    if (!(after.hobbies || []).includes(hobby)) changes.push({label:'Hobby', value:`-${hobby}`, tone:'negative'});
  }
  return changes;
}

function showEventResult(choice, outcome, before, after) {
  const changes = eventChanges(before, after);
  const changeList = changes.length
    ? `<ul class="event-changes" aria-label="Changes from this choice">${changes.map(change =>
        `<li><span>${esc(change.label)}</span><strong class="event-change--${change.tone}">${esc(change.value)}</strong></li>`
      ).join('')}</ul>`
    : '<p class="event-no-changes">No tracked stats, skills, personality, traits, or hobbies changed.</p>';
  const resultText = outcome || 'Your choice was saved, but the game did not return an outcome description.';

  eventResultContent.innerHTML = `<div class="event-panel">
    <p class="event-kicker">Decision recorded</p>
    <h2 id="event-result-title" tabindex="-1">You chose: ${esc(choice)}</h2>
    <p class="event-outcome" id="event-result-outcome">${esc(resultText)}</p>
    <section class="event-change-section" aria-labelledby="event-changes-title">
      <h3 id="event-changes-title">What changed</h3>${changeList}
    </section>
    <button type="button" class="btn event-result-close" data-event-result-close>Continue</button>
  </div>`;
  eventResultDialog.showModal();
  eventResultContent.querySelector('#event-result-title').focus({preventScroll:true});
}

function renderEvent(s) {
  if (!s.question) {
    if (eventDialog.open) eventDialog.close();
    activeEventKey = '';
    return;
  }

  const key = `${s.age}:${s.question.q}`;
  if (activeEventKey !== key) {
    activeEventKey = key;
    dismissedEventKey = '';
  }
  eventContent.innerHTML = `<div class="event-panel">
    <p class="event-kicker">Life event · Age ${s.age}</p>
    <h2 id="event-title" tabindex="-1">A moment in your story</h2>
    <p id="event-question">${esc(s.question.q)}</p>
    <div class="event-answer-list">
      ${s.question.a.map((answer, index) =>
        `<button type="button" class="btn answer-choice category-answer" data-event-choice="${index}">${esc(answer)}</button>`
      ).join('')}
    </div>
    <p class="event-progress" role="status" aria-live="polite"></p>
    <button type="button" class="btn secondary event-dismiss" data-event-dismiss>Close for now</button>
  </div>`;

  if (!eventDialog.open && dismissedEventKey !== key) {
    eventDialog.showModal();
    eventContent.querySelector('#event-title').focus({preventScroll:true});
  }
}

function confirmationDescription(action, label, target, details, amount, arg) {
  const person = target.replace(/\s+\([^)]*\)$/, '');
  const value = amount > 0 ? usd(amount) : 'the amount you enter';
  const activities = {
    play:'play', read:'read a book', study:'study hard', code:'learn to code',
    cook:'cook', music:'practice music', art:'paint', sport:'exercise',
    gym:'go to the gym', meditate:'meditate', party:'go to a party',
    vacation:'take a vacation', volunteer:'volunteer', donate:`donate ${money(1000000)}`,
    course:'take a business course', surgery:'have cosmetic surgery'
  };
  const descriptions = {
    ageup: 'If you continue, your character will age by one year. Their health, relationships, work or school, and finances will update, and a life event may appear.',
    answer: `If you continue, your character will choose “${target}”. This choice may change their stats, money, personality, or relationships.`,
    activity: `If you continue, your character will ${activities[arg] || label.toLowerCase()}. The activity may change relevant stats, and repeating it this year reduces positive effects.${details && details !== 'Free' ? ` Cost: ${details}.` : ''}`,
    doctor: `If you continue, your character will visit a doctor. Health may improve, and an illness may be cured. ${details}`,
    rehab: `If you continue, your character will attend rehabilitation and their addiction will be cleared. The treatment costs ${money(10000000)}.`,
    license: `If you continue, your character will take the driving test. It costs ${money(500000)}, and passing is not guaranteed.`,
    lottery: `If you continue, your character will buy a lottery ticket for ${money(100000)}. The jackpot is unlikely.`,
    oddjob: `If you continue, your character will ${arg === 'chores' ? 'help with chores at home' : arg === 'neighbor' ? 'help a neighbor' : 'help their family'} for a modest, variable payment.`,
    crime: 'If you continue, your character will attempt this crime. They may earn money, but getting caught can mean prison, a criminal record, and losing their job or school place.',
    jail: 'If you continue, your character will request parole. The request may be denied.',
    university: `If you continue, your character will enroll in ${target}. Tuition may apply unless they qualify for a scholarship.`,
    master: 'If you continue, your character will start a master’s degree and pay the listed tuition.',
    dropout: 'If you continue, your character will leave their current school program and lose the chance to complete it for now.',
    apply: `If you continue, your character will apply for ${target}. Hiring is not guaranteed.${details ? ` ${details}` : ''}`,
    workhard: 'If you continue, your character will work harder, improving performance while increasing stress.',
    raise: 'If you continue, your character will ask for a promotion. The request may fail and reduce performance.',
    quit: 'If you continue, your character will resign from their current job.',
    retire: 'If you continue, your character will retire and replace their salary with pension income.',
    buy: `If you continue, your character will buy ${target} and pay the listed price.${details ? ` ${details}` : ''}`,
    buycredit: `If you continue, your character will finance ${target}, taking on debt and paying the down payment.${details ? ` ${details}` : ''}`,
    sell: `If you continue, your character will sell ${target} and give up ownership.`,
    repair: `If you continue, your character will repair ${target} and pay the repair cost.`,
    rent: `If you continue, your character will change the rental status of ${target}.`,
    payoff: `If you continue, your character will pay off the remaining loan on ${target}.`,
    deposit: `If you continue, your character will move ${value} from cash into savings.`,
    withdraw: `If you continue, your character will move ${value} from savings into cash.`,
    lock: `If you continue, your character will move ${value} from savings into a time deposit.`,
    unlock: `If you continue, your character will withdraw ${value} from the time deposit and pay the early withdrawal fee.`,
    loan: `If you continue, your character will borrow ${value}, increasing their debt.`,
    repay: `If you continue, your character will use ${value} to repay debt.`,
    invest: `If you continue, your character will invest ${value} in ${target}. The investment value can rise or fall.`,
    divest: `If you continue, your character will sell their investment in ${target}.`,
    adopt: `If you continue, your character will adopt a child and pay ${money(30000000)}.`,
    chat: `If you continue, your character will talk with ${person}. Their relationship may change.`,
    compliment: `If you continue, your character will compliment ${person}, which may improve their relationship.`,
    hangout: `If you continue, your character will spend time with ${person}. Their relationship and happiness may improve.${details ? ` ${details}` : ''}`,
    gift: `If you continue, your character will give ${person} a gift, paying ${money(1000000)} to improve the relationship.`,
    insult: `If you continue, your character will insult ${person}. Their relationship may worsen, and a fight could affect health and reputation.`,
    askmoney: `If you continue, your character will ask ${person} for money. They may refuse, and the relationship may change.`,
    befriend: `If you continue, your character will ask ${person} to become friends. They may decline.`,
    flirt: `If you continue, your character will flirt with ${person}. They may respond positively or feel uncomfortable.`,
    date: `If you continue, your character will ask ${person} to start dating. They may accept or turn the offer down.`,
    confess: `If you continue, your character will tell ${person} how they feel. Closeness and social stats affect acceptance. A rejection lowers closeness and delays another attempt until next year.`,
    propose: `If you continue, your character will propose to ${person}. They may accept or decline, and a ring is required.`,
    marry_simple: `If you continue, your character will marry ${person} in a simple wedding for ${money(15000000)}.`,
    marry_grand: `If you continue, your character will marry ${person} in a grand wedding for ${money(200000000)}.`,
    marry_prenup: `If you continue, your character will offer ${person} a prenuptial agreement and pay ${money(25000000)} if accepted.`,
    therapy: `If you continue, your character and ${person} will attend couples counseling for ${money(2000000)}.`,
    baby: `If you continue, your character and ${person} will try to have a child. The attempt may not succeed.`,
    breakup: `If you continue, your character will break up with ${person}. They will become an ex, and happiness and closeness will fall.`,
    divorce: `If you continue, your character will divorce ${person} and pay ${money(10000000)}.`
  };
  return descriptions[action] || `If you continue, your character will choose “${label}” for “${target || label}”.${details ? ` ${details}` : ' This may affect their life and will be recorded in their story.'}`;
}

function requestConfirmation(options) {
  pendingConfirmation = {...options, trigger: options.trigger || document.activeElement};
  confirmationDialog.dataset.category = options.category || 'general';
  confirmationDialog.dataset.danger = options.danger ? 'true' : 'false';
  const amountField = options.amountRequired
    ? '<label class="confirm-amount">Amount in USD<input name="amount" type="number" min="0.01" max="62500000" step="0.01" required inputmode="decimal"></label>'
    : '';
  confirmationContent.innerHTML = `<form id="confirm-form">
    <h2 id="confirm-title">Are you sure you want to continue?</h2>
    <p class="confirm-description" id="confirm-description">${esc(options.description || confirmationDescription(options.action, options.label, options.target || '', options.details || '', 0, options.arg))}</p>
    ${amountField}
    <div class="confirm-actions"><button type="button" class="btn secondary" data-confirm-cancel>Cancel</button>
      <button type="submit" class="btn confirm-continue ${options.danger ? 'danger' : ''}">Continue</button></div>
  </form>`;
  confirmationDialog.showModal();
  confirmationContent.querySelector('[data-confirm-cancel]').focus();
}

confirmationContent.addEventListener('click', ev => {
  if (ev.target.closest('[data-confirm-cancel]')) confirmationDialog.close();
});
confirmationContent.addEventListener('input', ev => {
  if (!ev.target.matches('[name="amount"]') || !pendingConfirmation) return;
  const amount = Number.parseFloat(ev.target.value) || 0;
  document.getElementById('confirm-description').textContent = confirmationDescription(
    pendingConfirmation.action,
    pendingConfirmation.label,
    pendingConfirmation.target || '',
    pendingConfirmation.details || '',
    amount,
    pendingConfirmation.arg
  );
});
confirmationContent.addEventListener('submit', async ev => {
  ev.preventDefault();
  if (!pendingConfirmation) return;
  const pending = pendingConfirmation;
  const amountInput = ev.target.elements.namedItem('amount');
  const amount = amountInput ? Number.parseFloat(amountInput.value) : 0;
  pendingConfirmation = null;
  confirmationDialog.close();
  if (pending.kind === 'delete') {
    if (await api(pending.body)) home();
  } else {
    send({...pending.body, amount});
  }
});
confirmationDialog.addEventListener('close', () => {
  const trigger = pendingConfirmation && pendingConfirmation.trigger;
  pendingConfirmation = null;
  if (trigger && trigger.isConnected) trigger.focus({preventScroll:true});
});
function closeOnEscape(dialog) {
  dialog.addEventListener('keydown', ev => {
    if (ev.key !== 'Escape') return;
    ev.preventDefault();
    dialog.close();
  });
}
closeOnEscape(confirmationDialog);
closeOnEscape(document.getElementById('stats-dialog'));
closeOnEscape(eventDialog);
closeOnEscape(eventResultDialog);
confirmationDialog.addEventListener('click', ev => {
  if (ev.target === ev.currentTarget) confirmationDialog.close();
});

function toast(msg) {
  const t = document.getElementById('toast');
  t.textContent = msg; t.className = 'show';
  clearTimeout(t.timer); t.timer = setTimeout(() => t.className = '', 3500);
}
async function api(body) {
  if (busy) return null;
  busy = true;
  try {
    const r = await fetch('api.php', {method:'POST', headers:{'Content-Type':'application/json','X-CSRF':CSRF}, body:JSON.stringify(body)});
    if (r.status === 401) { location.href = 'auth.php?mode=login'; return null; }
    const d = await r.json();
    if (d.error) { toast(d.error); return null; }
    return d;
  } catch (e) { toast('Could not connect to the server.'); return null; }
  finally { busy = false; }
}

async function home() {
  const d = await api({action:'list'});
  if (!d) return;
  cur = null;
  document.getElementById('game-nav').hidden = true;
  document.getElementById('stats-dialog').close();
  document.body.classList.remove('game-playing');
  app.setAttribute('aria-busy', 'false');
  const slots = [1,2,3].map(n => {
    const s = d.sims.find(x => +x.slot === n);
    if (s) return `<div class="card"><h3>${esc(s.name)} ${+s.alive ? '' : '<span class="status-tag">Deceased</span>'}</h3><p>Age ${s.age} · Health ${s.health}%<br>${money(+s.money + +s.bank)}</p>
      <button type="button" class="btn" data-open="${s.id}" data-name="${esc(s.name)}">Play</button> <button type="button" class="btn danger" data-del="${s.id}" data-name="${esc(s.name)}">Delete</button></div>`;
    return `<form class="card form" data-slot="${n}"><h3>Slot ${n}: a new life</h3>
      <label>Name<input name="name" required minlength="2" maxlength="40"></label>
      <label>Gender<select name="gender"><option value="L">Male</option><option value="P">Female</option></select></label>
      <label>City<select name="city">${CITIES.map(c => `<option>${c}</option>`).join('')}</select></label>
      <button type="submit" class="btn">Start life</button></form>`;
  });
  app.innerHTML = `<h2>Choose a life</h2><div class="grid">${slots.join('')}</div>`;
}

const statCard = (label, value, bad) => {
  const progress = Math.max(0, Math.min(100, Number(value) || 0));
  const tone = {Health:'teal',Happiness:'amber',Smarts:'blue',Looks:'coral',Fitness:'teal',Stress:'coral',Discipline:'blue',Karma:'amber',Reputation:'blue',Addiction:'coral'}[label] || 'teal';
  return `<article class="metric-card tone-${tone}"><div class="metric-heading"><span>${label}</span><b>${value}</b></div>
    <div class="metric-progress ${bad && progress > 65 ? 'low' : ''}" role="progressbar" aria-label="${label}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${progress}"><span style="width:${progress}%"></span></div></article>`;
};
const infoCard = (label, value, detail = '') => `<article class="metric-card"><span>${label}</span><b>${value}</b>${detail ? `<small>${detail}</small>` : ''}</article>`;

function renderStats(s) {
  const content = document.getElementById('stats-content');
  const people = s.people || [];
  const career = s.career || {};
  const peopleRoles = {ayah:'Father',ibu:'Mother',saudara:'Sibling',anak:'Child',kenalan:'Acquaintance',teman:'Friend',sahabat:'Close Friend',mantan:'Ex',pacar:'Partner',tunangan:'Fiance',pasangan:'Spouse'};
  const personality = {openness:'Openness',conscientiousness:'Conscientiousness',extraversion:'Extraversion',agreeableness:'Agreeableness',neuroticism:'Neuroticism'};
  const skills = {coding:'Coding',cooking:'Cooking',music:'Music',art:'Art',sport:'Sports',social:'Social',business:'Business',writing:'Writing'};
  const panels = {
    summary:`<div class="metric-grid summary-grid">
      ${infoCard('Cash and savings', money(+s.money + +s.bank))}
      ${infoCard('Net worth', money(s.networth))}
      ${statCard('Health', s.health)}
      ${statCard('Happiness', s.happiness)}
    </div>`,
    finances:`<div class="metric-grid">
      ${infoCard('Cash', money(s.money))}${infoCard('Savings', money(s.bank))}
      ${infoCard('Time deposit', money(s.deposit))}${infoCard('Debt', money(s.debt))}
      ${infoCard('Credit score', s.credit)}${infoCard('Net worth', money(s.networth))}
    </div>
    <section class="stats-section"><h3>Assets</h3>${s.assets && s.assets.length
      ? `<div class="metric-grid">${s.assets.map(a => infoCard(a.name, money(a.value), `Condition ${a.cond}%${a.loan ? ` · Loan ${money(a.loan)}` : ''}${a.rented ? ' · Rented out' : ''}`)).join('')}</div>`
      : '<p class="empty-note">No assets owned yet.</p>'}</section>
    <section class="stats-section"><h3>Investments</h3>${s.investments && s.investments.length
      ? `<div class="metric-grid">${s.investments.map(i => infoCard(i.name, money(i.value), `${Number(i.shares).toLocaleString('en-US')} shares`)).join('')}</div>`
      : '<p class="empty-note">No investments yet.</p>'}</section>`,
    character:`<div class="metric-grid">
      ${statCard('Smarts', s.smarts)}${statCard('Looks', s.looks)}${statCard('Fitness', s.fitness)}
      ${statCard('Stress', s.stress, true)}${statCard('Discipline', s.discipline)}
      ${statCard('Karma', s.karma)}${statCard('Reputation', s.reputation)}${statCard('Addiction', s.addict, true)}
    </div>
    <section class="stats-section"><h3>Personality</h3><div class="metric-grid">${Object.entries(personality).map(([key,label]) => statCard(label, s.p[key])).join('')}</div></section>
    <section class="stats-section"><h3>Skills</h3><div class="metric-grid">${Object.entries(skills).map(([key,label]) => statCard(label, s.skills[key])).join('')}</div></section>
    <section class="stats-section"><h3>Traits</h3><p>${s.traits.length ? s.traits.map(t => `<span class="chip">${esc(t)}</span>`).join('') : 'No traits yet.'}</p></section>
    <section class="stats-section"><h3>Hobbies</h3><p>${s.hobbies.length ? s.hobbies.map(esc).join(', ') : 'No hobbies yet.'}</p></section>`,
    career:`<div class="metric-grid">
      ${infoCard('Education', career.education || 'No diploma', career.currentEducation || '')}
      ${infoCard('Major', career.major || 'None')}
      ${infoCard('Career', career.job || 'No current job')}
      ${infoCard('Annual salary', money(career.salary || 0))}
      ${infoCard('Performance', `${career.performance || 0}%`)}
      ${infoCard('Years in current job', career.jobYears || 0)}
      ${infoCard('Years worked', career.workedYears || 0)}
      ${infoCard('Pension income', money(career.pension || 0))}
      ${infoCard('School grade', `${career.grade || 0}%`, career.schoolYear ? `Year ${career.schoolYear}` : '')}
      ${infoCard('Driving license', career.license ? 'Yes' : 'No')}
      ${infoCard('Criminal record', career.record || 0)}
    </div>`,
    relationships:people.length
      ? `<div class="metric-grid">${people.map(person => infoCard(esc(person.name), peopleRoles[person.role] || esc(person.role),
          `Age ${person.age} · Relationship ${person.affinity}% · Compatibility ${person.compatibility}%${person.job ? ` · ${esc(person.job)}` : ''}`)).join('')}</div>`
      : '<p class="empty-note">No relationships yet.</p>'
  };
  const tabs = [['summary','Summary'],['finances','Finances'],['character','Character'],['career','Career & Education'],['relationships','Relationships']];
  content.innerHTML = `<div class="stats-heading"><div><h2 id="stats-title">Life stats</h2><p>Every part of this life, in one place.</p></div><button type="button" class="btn secondary" id="close-stats">Close</button></div>
    <nav class="stats-tabs" aria-label="Statistics categories">${tabs.map(([key,label]) => `<button type="button" data-stats-tab="${key}" aria-pressed="${statsTab === key}">${label}</button>`).join('')}</nav>
    <section class="stats-panel" aria-live="polite">${panels[statsTab]}</section>`;
}

const socialHints = {
  chat:'Build familiarity through conversation.',
  compliment:'Make them feel appreciated.',
  hangout:'Spend time together and improve your relationship.',
  gift:'Give a gift to improve your relationship.',
  insult:'Lower your relationship and risk a fight.',
  askmoney:'Ask a parent for an allowance or financial help.',
  befriend:'Ask an acquaintance to become a friend.',
  flirt:'Show romantic interest.',
  date:'Ask them to start dating.',
  confess:'Tell your friend how you feel. Closeness and social stats affect their answer.',
  propose:'Propose. You need a ring and at least one year of dating.',
  marry_simple:`Get married with a simple ceremony. Costs ${money(15000000)}.`,
  marry_grand:`Get married with a grand ceremony. Costs ${money(200000000)}.`,
  marry_prenup:`Get married with a prenuptial agreement. Costs ${money(25000000)}.`,
  therapy:`Attend counseling together. Costs ${money(2000000)}.`,
  baby:'Try to have a child together.',
  breakup:'End the relationship.',
  divorce:`End the marriage. Costs ${money(10000000)}.`
};

function nextStep(s) {
  if (s.question) return 'Choose one response to continue your story.';
  if (s.jail) return 'You are in prison. Advance a year or request parole.';
  if (s.age === 0) return 'Press Begin Year 1 to start. Events will give you choices as your life unfolds.';
  if (s.age < 3) return 'Press Age Up to continue. More activities become available at age 3.';
  return 'Choose an action below, or press Age Up when you are ready for the next year.';
}

function render() {
  const s = cur.sim;
  const historyDetails = app.querySelector('details.life-history');
  if (historyDetails) historyOpen = historyDetails.open;

  const gameNav = document.getElementById('game-nav');
  gameNav.hidden = !s.alive;
  document.body.classList.toggle('game-playing', s.alive);
  gameNav.querySelectorAll('[data-tab]').forEach(button => {
    const active = button.dataset.tab === tab;
    button.classList.toggle('on', active);
    button.setAttribute('aria-pressed', String(active));
  });

  let main;
  if (!s.alive) {
    main = `<div class="card"><h2 tabindex="-1">${esc(s.name)} has died</h2><p>Age ${s.age}, cause: ${esc(illnessName(s.cause))}. Net worth: ${money(s.networth)}.</p>
      ${s.heirs.map(h => `<button type="button" class="btn secondary" data-heir="${h[0]}">Continue as ${esc(h[1])} (age ${h[2]})</button> `).join('')}</div>`;
  } else {
    const makeButton = (b, item) => {
      const hint = tab === 'relations' ? socialHints[b[1]] : '';
      const reason = s.question ? 'Answer the current event first.' : (b[4] || '');
      const blocked = reason ? 'disabled' : '';
      const variant = ['insult','breakup','divorce','crime','sell','quit','dropout'].includes(b[1]) ? 'danger' : 'secondary';
      const categoryClass = variant === 'danger' ? '' : `category-action category-${tab}`;
      const detail = reason ? `Unavailable: ${reason}` : hint;
      return `<button type="button" class="btn sm ${variant} ${categoryClass}" data-a="${esc(b[1])}" data-arg="${esc(b[2])}" data-ask="${b[3] ? 1 : ''}"
        data-target="${esc(item.t)}" data-details="${esc(hint || item.d)}" ${blocked}>
        <span>${esc(b[0])}</span>${detail ? `<small>${esc(detail)}</small>` : ''}</button>`;
    };
    const sections = (s.menus[tab] || []).map((sec, sectionIndex) => {
      const items = sec.items.map((it, itemIndex) => {
        const copy = `<div class="option-copy"><b>${esc(it.t)}</b><small>${esc(it.d)}</small></div>`;
        if (tab === 'relations') {
          const key = `${tab}:person:${sectionIndex}:${itemIndex}`;
          const isOpen = menuOpen.has(key) ? menuOpen.get(key) : false;
          const actionCount = it.b.length;
          return `<details class="person-option" data-menu-key="${key}" ${isOpen ? 'open' : ''}>
            <summary>${copy}<small class="dropdown-count">${actionCount} ${actionCount === 1 ? 'action' : 'actions'}</small></summary>
            <div class="action-buttons social-action-buttons">${it.b.map(button => makeButton(button, it)).join('')}</div>
          </details>`;
        }
        return `<div class="option-row ${it.b.length ? '' : 'is-static'}">${copy}${it.b.length ? `<div class="action-buttons">${it.b.map(button => makeButton(button, it)).join('')}</div>` : ''}</div>`;
      }).join('');
      const key = `${tab}:section:${sectionIndex}`;
      const isOpen = menuOpen.has(key) ? menuOpen.get(key) : sectionIndex === 0;
      const itemCount = sec.items.length;
      const countLabel = tab === 'relations'
        ? `${itemCount} ${itemCount === 1 ? 'person' : 'people'}`
        : `${itemCount} ${itemCount === 1 ? 'option' : 'options'}`;
      return `<details class="action-section" data-menu-key="${key}" ${isOpen ? 'open' : ''}>
        <summary><span class="section-title">${esc(sec.title)}</span><small class="dropdown-count">${countLabel}</small></summary>
        <div class="section-items">${items}</div>
      </details>`;
    }).join('');
    const emptyMessage = tab === 'activity' && s.age < 3
      ? 'Activities become available at age 3. Use Age Up to continue.'
      : 'Nothing to choose here right now. Try another category or continue to the next year.';
    main = `<div class="card menu-card" data-category="${tab}">${tab === 'activity' ? '<p class="menu-hint">Repeating an activity halves its positive effects each time until next year.</p>' : ''}
        ${sections || `<p class="empty-note">${emptyMessage}</p>`}</div>`;
  }

  const latestLog = cur.logs[0];
  const latestSummary = latestLog ? `Latest: ${latestLog.message}` : 'Your story will appear here.';
  app.innerHTML = `<div class="game">
    <section class="game-primary">
      ${s.alive ? `<div class="card next-step"><div><h2 tabindex="-1">Your next step</h2><p>${esc(nextStep(s))}</p></div>
        <button type="button" class="btn age" data-a="ageup" data-category="general" ${s.question ? 'disabled' : ''}>${s.age === 0 ? 'Begin Year 1' : 'Age Up'}</button>
        ${s.question ? '<small class="disabled-reason">Answer the current event first.</small>' : ''}</div>` : ''}
      ${s.question ? '<div class="event-reminder"><span>A life event is waiting for your choice.</span><button type="button" class="btn secondary" data-event-open>Open event</button></div>' : ''}
      ${s.alive ? `<section class="card game-status" aria-label="Life summary">
        <div class="status-heading"><div><h2>${esc(s.name)}</h2><p>Age ${s.age} · ${esc(s.city)}</p></div>
          <button type="button" class="btn secondary stats-open" data-stats-open>All stats</button></div>
        <div class="state-tags">${s.illness ? `<span class="status-tag">Illness: ${esc(illnessName(s.illness))}</span>` : ''}${s.jail ? '<span class="status-tag">In prison</span>' : ''}</div>
        <div class="metric-grid status-overview-grid">
          ${statCard('Health', s.health)}${statCard('Happiness', s.happiness)}${statCard('Smarts', s.smarts)}
          ${statCard('Looks', s.looks)}${statCard('Fitness', s.fitness)}${statCard('Stress', s.stress, true)}
          ${infoCard('Cash + savings', money(+s.money + +s.bank))}${infoCard('Net worth', money(s.networth))}
        </div>
      </section>` : ''}
      ${main}
      <details class="life-history" ${historyOpen ? 'open' : ''}>
        <summary><span><b>Life history</b><small>${esc(latestSummary)}</small></span><small>${cur.logs.length} recent events</small></summary>
        <div class="history-list">${cur.logs.length
          ? cur.logs.map(l => `<p><small>Age ${l.age}</small>${esc(l.message)}</p>`).join('')
          : '<p class="empty-note">Your story will appear here as you play.</p>'}</div>
      </details>
    </section>
  </div>`;

  app.setAttribute('aria-busy', 'false');
  renderStats(s);
  renderEvent(s);
  app.querySelector('details.life-history')?.addEventListener('toggle', ev => { historyOpen = ev.currentTarget.open; });
}

app.addEventListener('toggle', ev => {
  const details = ev.target;
  if (details instanceof HTMLDetailsElement && details.dataset.menuKey) {
    menuOpen.set(details.dataset.menuKey, details.open);
  }
}, true);

async function send(body) {
  const keyboardInitiated = document.activeElement?.matches(':focus-visible') ?? false;
  const answeringEvent = body.action === 'answer' && cur?.sim?.question;
  const beforeEventAnswer = answeringEvent ? cur.sim : null;
  const eventChoice = answeringEvent ? cur.sim.question.a[Number(body.arg)] : '';
  const ageButton = body.action === 'ageup' ? app.querySelector('[data-a="ageup"]') : null;
  if (ageButton) {
    ageButton.disabled = true;
    ageButton.textContent = cur.sim.eventDueNextYear ? 'Creating event...' : 'Advancing year...';
    app.setAttribute('aria-busy', 'true');
  }
  if (answeringEvent) {
    eventContent.setAttribute('aria-busy', 'true');
    eventContent.querySelector('.event-progress').textContent = 'Saving your choice...';
    eventContent.querySelectorAll('[data-event-choice]').forEach(button => { button.disabled = true; });
  }
  const d = await api(body);
  if (!d) {
    if (ageButton?.isConnected) {
      ageButton.disabled = false;
      ageButton.textContent = cur.sim.age === 0 ? 'Begin Year 1' : 'Age Up';
    }
    if (answeringEvent) {
      eventContent.setAttribute('aria-busy', 'false');
      eventContent.querySelector('.event-progress').textContent = 'Your choice was not saved. Select an option to try again.';
      eventContent.querySelectorAll('[data-event-choice]').forEach(button => { button.disabled = false; });
    }
    app.setAttribute('aria-busy', 'false');
    return;
  }
  const newest = d.logs[0]?.message;
  if (body.action === 'get') {
    tab = 'activity'; historyOpen = false; statsTab = 'summary';
  }
  cur = d; render();
  if (answeringEvent) {
    eventContent.setAttribute('aria-busy', 'false');
    showEventResult(eventChoice, newest, beforeEventAnswer, d.sim);
  }
  const dialog = document.getElementById('stats-dialog');
  if (dialog.open) dialog.close();
  if (keyboardInitiated && !d.sim.question && !answeringEvent) {
    const target = app.querySelector('.next-step h2, .game-primary > .card h2');
    target?.focus({preventScroll:true});
  }
  if (newest && !['get','ageup','answer'].includes(body.action)) toast(newest);
}

eventContent.addEventListener('click', ev => {
  if (ev.target.closest('[data-event-dismiss]')) {
    eventDialog.close();
    return;
  }
  const button = ev.target.closest('[data-event-choice]');
  if (!button || button.disabled || busy || !cur?.sim?.question) return;
  const index = Number(button.dataset.eventChoice);
  if (!Number.isInteger(index) || typeof cur.sim.question.a[index] !== 'string') {
    toast('This event is no longer available. Reload the page and try again.');
    return;
  }
  send({action:'answer', id:cur.id, arg:String(index)});
});
eventResultContent.addEventListener('click', ev => {
  if (ev.target.closest('[data-event-result-close]')) eventResultDialog.close();
});
eventDialog.addEventListener('close', () => {
  if (cur?.sim?.question) {
    dismissedEventKey = `${cur.sim.age}:${cur.sim.question.q}`;
    app.querySelector('[data-event-open]')?.focus({preventScroll:true});
  }
});
eventDialog.addEventListener('click', ev => {
  if (ev.target === ev.currentTarget) eventDialog.close();
});
eventResultDialog.addEventListener('close', () => {
  app.querySelector('.next-step h2')?.focus({preventScroll:true});
});

app.addEventListener('click', async ev => {
  const b = ev.target.closest('button');
  if (!b || b.disabled) return;
  const d = b.dataset;
  if (d.statsOpen !== undefined) {
    statsTab = 'summary'; renderStats(cur.sim);
    document.getElementById('stats-dialog').showModal();
  } else if (d.open) {
    requestConfirmation({kind:'send', body:{action:'get', id:+d.open}, action:'open', label:'Play', target:d.name,
      description:`If you continue, your character’s saved life for ${d.name} will load. No time will pass until you choose an action.`, trigger:b});
  } else if (d.del) {
    requestConfirmation({kind:'delete', body:{action:'delete', id:+d.del}, action:'delete', label:'Delete', target:d.name,
      description:`If you continue, ${d.name}’s life and its saved history will be permanently deleted.`, danger:true, trigger:b});
  } else if (d.heir) {
    const heir = cur.sim.heirs.find(person => String(person[0]) === d.heir);
    requestConfirmation({kind:'send', body:{action:'heir', id:cur.id, arg:d.heir}, action:'heir', label:'Continue as heir', target:heir ? heir[1] : 'your heir',
      description:`If you continue, your character will continue life as ${heir ? heir[1] : 'their heir'}${heir ? ` at age ${heir[2]}` : ''}, receiving a share of the family inheritance.`, trigger:b});
  } else if (d.eventOpen !== undefined && cur?.sim?.question) {
    dismissedEventKey = '';
    renderEvent(cur.sim);
  }
  else if (d.a) {
    requestConfirmation({kind:'send', body:{action:d.a, id:cur.id, arg:d.arg}, action:d.a,
      label:b.querySelector('span')?.textContent.trim() || d.a, target:d.target || '', details:d.details || '',
      arg:d.arg, amountRequired:Boolean(d.ask), danger:b.classList.contains('danger'), category:d.category || tab, trigger:b});
  }
});
document.getElementById('game-nav').addEventListener('click', ev => {
  const button = ev.target.closest('button[data-tab]');
  if (!button || !cur?.sim?.alive) return;
  tab = button.dataset.tab; render();
  document.querySelector(`#game-nav [data-tab="${tab}"]`)?.focus();
});
document.getElementById('stats-content').addEventListener('click', ev => {
  const button = ev.target.closest('button');
  if (!button) return;
  if (button.dataset.statsTab) { statsTab = button.dataset.statsTab; renderStats(cur.sim); }
  else if (button.id === 'close-stats') document.getElementById('stats-dialog').close();
});
document.getElementById('stats-dialog').addEventListener('click', ev => {
  if (ev.target === ev.currentTarget) ev.currentTarget.close();
});
app.addEventListener('submit', ev => {
  ev.preventDefault();
  const f = ev.target;
  const formData = Object.fromEntries(new FormData(f));
  requestConfirmation({kind:'send', body:{action:'create', slot:+f.dataset.slot, ...formData}, action:'create',
    label:'Start life', target:formData.name,
    description:`If you continue, a new character named ${formData.name} will be created in slot ${f.dataset.slot}. Your other lives will not change.`,
    trigger:f.querySelector('button[type="submit"]')});
});
document.getElementById('home').onclick = home;
home();
