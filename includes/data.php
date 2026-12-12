<?php
// All game content lives here. Add entries to expand jobs, items, activities, and questions.
const IDR_PER_USD = 16000;
const MALE = ['Budi','Andi','Rizky','Dimas','Fajar','Bagus','Arif','Yoga','Kevin','Daniel','Rafi','Galih','Hendra','Iqbal','Johan','Surya'];
const FEMALE = ['Siti','Dewi','Putri','Ayu','Nadia','Rina','Maya','Intan','Clara','Sarah','Lestari','Wulan','Anisa','Bella','Citra','Tiara'];
const LAST = ['Santoso','Wijaya','Pratama','Saputra','Nugroho','Lim','Siregar','Hidayat','Kusuma','Maharani','Tanjung','Setiawan'];
const CITIES = ['Jakarta','Bandung','Surabaya','Medan','Yogyakarta','Denpasar','Makassar','Semarang'];

// code => [name, minimum age, minimum education, major, minimum smarts, skill, skill level, annual salary]
// education: 0 none, 1 primary, 2 middle school, 3 high school, 4 bachelor's, 5 master's
const JOBS = [
 'paper'   => ['Newspaper Delivery (part-time)',14,1,'',0,'',0,6000000],
 'barista' => ['Part-time Barista',16,2,'',0,'',0,15000000],
 'cashier' => ['Cashier',18,2,'',0,'',0,36000000],
 'driver'  => ['Rideshare Driver',18,1,'',0,'',0,42000000],
 'chef'    => ['Chef',18,3,'',30,'cooking',30,72000000],
 'athlete' => ['Professional Athlete',17,2,'',0,'sport',60,240000000],
 'musician'=> ['Musician',17,2,'',0,'music',55,120000000],
 'artist'  => ['Illustrator',18,3,'',0,'art',40,84000000],
 'writer'  => ['Writer',18,3,'',45,'writing',40,78000000],
 'police'  => ['Police Officer',19,3,'',40,'sport',20,84000000],
 'sales'   => ['Sales Representative',19,3,'',30,'social',20,66000000],
 'dev'     => ['Software Developer',20,3,'',55,'coding',45,180000000],
 'teacher' => ['Teacher',22,4,'pendidikan',55,'',0,72000000],
 'account' => ['Accountant',22,4,'ekonomi',60,'',0,120000000],
 'engineer'=> ['Engineer',22,4,'teknik',65,'',0,168000000],
 'lawyer'  => ['Lawyer',23,4,'hukum',70,'social',30,216000000],
 'doctor'  => ['Doctor',25,5,'kedokteran',80,'',0,360000000],
 'manager' => ['Business Manager',26,4,'ekonomi',65,'business',40,300000000],
];
const MAJORS = ['teknik'=>'Engineering','ekonomi'=>'Economics','hukum'=>'Law','kedokteran'=>'Medicine','pendidikan'=>'Education','seni'=>'Arts'];
const LEVELS = ['Junior','Associate','Senior','Lead','Director'];

// code => [name, category, price, annual upkeep, annual value change %, annual happiness bonus]
const SHOP = [
 'phone'  => ['Smartphone','Goods',5000000,0,-20,2],
 'laptop' => ['Laptop','Goods',12000000,0,-18,2],
 'guitar' => ['Guitar','Goods',2500000,0,-8,2],
 'console'=> ['Game Console','Goods',8000000,0,-15,4],
 'ring'   => ['Diamond Ring','Jewelry',20000000,0,2,1],
 'watch'  => ['Luxury Watch','Jewelry',90000000,1000000,4,3],
 'motor'  => ['Motorcycle','Vehicle',22000000,1500000,-10,3],
 'car'    => ['Family Car','Vehicle',250000000,12000000,-9,5],
 'sport'  => ['Sports Car','Vehicle',1800000000,90000000,-7,10],
 'apart'  => ['Apartment','Property',450000000,6000000,4,5],
 'house'  => ['Family Home','Property',900000000,10000000,6,7],
 'villa'  => ['Luxury Villa','Property',4500000000,70000000,7,12],
 'warung' => ['Food Stall','Business',50000000,0,2,2],
 'cafe'   => ['Cafe','Business',350000000,0,3,3],
 'startup'=> ['Tech Startup','Business',1200000000,0,5,3],
 'cat'    => ['Cat','Pet',1500000,2000000,0,5],
 'dog'    => ['Dog','Pet',3000000,3500000,0,6],
];
const STOCKS = ['bluechip'=>['Blue-Chip Stocks',8,12],'tech'=>['Tech Stocks',12,30],'gold'=>['Gold',5,8],'crypto'=>['Cryptocurrency',10,75]]; // [name, average %, volatility %]

// code => [group, name, minimum age, maximum age, cost, effects]
// effects: stat, p.<personality>, s.<skill>
const ACTS = [
 'play'    => ['Leisure','Play',3,14,0,['happiness'=>6,'p.extraversion'=>2,'s.social'=>2]],
 'read'    => ['Mind','Read a Book',5,120,0,['smarts'=>3,'p.openness'=>2,'s.writing'=>3]],
 'study'   => ['Mind','Study Hard',6,60,0,['smarts'=>4,'discipline'=>3,'stress'=>5,'p.conscientiousness'=>2,'grade'=>8]],
 'code'    => ['Hobbies','Learn to Code',9,120,0,['smarts'=>2,'s.coding'=>7]],
 'cook'    => ['Hobbies','Cook',8,120,200000,['happiness'=>2,'s.cooking'=>7]],
 'music'   => ['Hobbies','Practice Music',5,120,100000,['happiness'=>3,'s.music'=>7,'p.openness'=>1]],
 'art'     => ['Hobbies','Paint',4,120,100000,['stress'=>-5,'s.art'=>7,'p.openness'=>2]],
 'sport'   => ['Fitness','Exercise',6,80,0,['fitness'=>7,'health'=>3,'stress'=>-5,'s.sport'=>6]],
 'gym'     => ['Fitness','Go to the Gym',15,75,1500000,['fitness'=>10,'looks'=>3,'health'=>3,'discipline'=>2,'s.sport'=>4]],
 'meditate'=> ['Mind','Meditate',10,120,0,['stress'=>-14,'happiness'=>3,'p.neuroticism'=>-3]],
 'party'   => ['Leisure','Go to a Party',17,60,600000,['happiness'=>10,'stress'=>-8,'health'=>-3,'p.extraversion'=>3,'s.social'=>5]],
 'vacation'=> ['Leisure','Take a Vacation',5,120,8000000,['happiness'=>16,'stress'=>-25,'p.openness'=>2]],
 'volunteer'=>['Community','Volunteer',12,120,0,['karma'=>8,'reputation'=>4,'p.agreeableness'=>3,'s.social'=>3]],
 'donate'  => ['Community','Donate $62.50',15,120,1000000,['karma'=>7,'reputation'=>3,'happiness'=>3]],
 'course'  => ['Career','Take a Business Course',17,70,3000000,['s.business'=>10,'smarts'=>2]],
 'surgery' => ['Fitness','Cosmetic Surgery',18,70,50000000,['looks'=>15,'health'=>-8]],
];

// [minimum age, maximum age, question, [[answer, effects, outcome], ...]]
const QUESTIONS = [
 [1,4,'You find a crayon beside a white wall.',[['You draw on the wall',['s.art'=>8,'p.openness'=>5,'discipline'=>-4],'Your art brightens the living room.'],['You draw on paper',['s.art'=>4,'discipline'=>4],'Your mother puts your drawing on the fridge.']]],
 [2,5,'Another child asks to borrow your toy.',[['You share it',['p.agreeableness'=>7,'karma'=>3],'You play together.'],['You say no',['p.agreeableness'=>-6,'happiness'=>2],'You keep the toy to yourself.']]],
 [3,7,'You hear music coming from a neighbor\'s house.',[['You sing along',['s.music'=>8,'p.extraversion'=>4],'Your neighbors applaud.'],['You listen quietly',['s.music'=>4,'p.openness'=>3,'p.extraversion'=>-2],'The melody stays with you.']]],
 [6,11,'A classmate is being bullied at school.',[['You stand up for them',['karma'=>7,'p.agreeableness'=>4,'reputation'=>4],'People see you as brave.'],['You tell a teacher',['p.conscientiousness'=>5,'discipline'=>3],'The teacher handles the situation.'],['You join in',['karma'=>-10,'p.agreeableness'=>-7],'Your classmate starts crying.']]],
 [7,12,'What would you like for your birthday?',[['You choose a ball',['s.sport'=>9,'fitness'=>4],'You play with it every afternoon.'],['You choose an encyclopedia',['smarts'=>5,'p.openness'=>5],'Your curiosity grows.'],['You choose a video game',['happiness'=>8,'s.coding'=>5,'fitness'=>-3],'You wonder how games are made.']]],
 [8,15,'Your homework is piling up, but a friend asks you to play.',[['You finish your homework',['discipline'=>7,'p.conscientiousness'=>5,'grade'=>8],'Your grades stay on track.'],['You play first',['happiness'=>6,'p.extraversion'=>3,'grade'=>-8],'You have fun, but turn in your homework late.']]],
 [8,16,'Your family asks you to cook dinner.',[['You try a new recipe',['s.cooking'=>10,'p.openness'=>4],'It turns out surprisingly good.'],['You order takeout',['happiness'=>2,'discipline'=>-2],'Everyone gets fed.']]],
 [10,17,'You find a wallet full of cash on the street.',[['You return it',['karma'=>10,'reputation'=>5],'Its owner is very grateful.'],['You keep the money',['karma'=>-9,'money'=>160000],'You pocket $10.00.']]],
 [12,18,'Your school is recruiting for its after-school clubs.',[['You join debate club',['s.social'=>8,'s.writing'=>5,'p.extraversion'=>4],'You become more confident speaking up.'],['You join robotics club',['s.coding'=>10,'smarts'=>3],'Your first robot springs to life.'],['You join a sports team',['s.sport'=>10,'fitness'=>6],'You make the starting lineup.']]],
 [13,19,'Someone offers you a cigarette.',[['You refuse firmly',['discipline'=>6,'health'=>2],'You look after yourself.'],['You try it once',['health'=>-8,'p.openness'=>2,'addict'=>1],'You cough, but feel curious.']]],
 [16,30,'A friend asks you to start an online shop together.',[['Invest in it',['s.business'=>12,'money'=>-300000,'p.openness'=>3],'You learn a lot about business.'],['Turn it down',['p.openness'=>-3],'You focus on other things.']]],
 [18,60,'Your boss or professor asks you to give an unexpected presentation.',[['Take the challenge',['s.social'=>8,'reputation'=>5,'stress'=>6,'p.extraversion'=>3],'Your presentation gets praised.'],['Avoid it',['stress'=>-3,'p.neuroticism'=>4,'reputation'=>-3],'Someone else steps in.']]],
 [18,65,'Someone offers you an investment promising 50% monthly returns.',[['Turn it down',['smarts'=>2,'p.conscientiousness'=>4],'It turns out to be a scam.'],['Invest $125.00',['money'=>-2000000,'stress'=>10,'happiness'=>-6],'They run off with your money.']]],
 [20,70,'You have been feeling exhausted lately.',[['Take a break',['stress'=>-18,'health'=>5],'You start to recover.'],['Push through',['stress'=>12,'health'=>-7,'discipline'=>4,'money'=>2000000],'You earn a bonus, but your body protests.']]],
 [25,80,'A neighbor needs help moving.',[['Help them',['karma'=>6,'p.agreeableness'=>4,'fitness'=>2],'You grow closer.'],['Pretend to be busy',['karma'=>-3,'p.agreeableness'=>-3],'You stay home and relax.']]],
 [30,80,'You want to find something to do with your free time.',[['Start gardening',['stress'=>-10,'health'=>3,'s.cooking'=>3],'Your garden flourishes.'],['Write your memoirs',['s.writing'=>10,'p.openness'=>3],'You finish the first chapter.'],['Join a hobby group',['s.social'=>8,'happiness'=>6,'p.extraversion'=>3],'You meet some new people.']]],
 [55,130,'A grandchild or young person asks you for life advice.',[['Tell them a story',['happiness'=>8,'reputation'=>4],'They listen closely.'],['Keep it brief',['stress'=>-3],'Your advice is short and wise.']]],
 [1,130,'A storm rolls in on your day off.',[['You play in the rain',['happiness'=>7,'health'=>-4,'p.openness'=>3],'It is fun, until you start sneezing.'],['You stay inside',['stress'=>-5,'p.extraversion'=>-2],'You enjoy a quiet day at home.']]],
];
