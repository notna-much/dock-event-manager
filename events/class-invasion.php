<?php
if (!defined('ABSPATH')) exit;

class DEM_Invasion {

    public function __construct() {
        add_action('wp_footer', [$this,'render_invasion']);
        add_action('wp_ajax_dem_hit_cog', [$this,'reward_player']);
        add_action('wp_ajax_nopriv_dem_hit_cog', [$this,'reward_player']);
    }

    public function render_invasion() {

        $invasion = get_option('dem_invasion_active');

        if (!$invasion || !is_array($invasion)) return;

        $type       = esc_html($invasion['type']);
        $image      = esc_url($invasion['image']);
        $summoner   = esc_html($invasion['by']);
        $ends       = intval($invasion['expires']);

        if(time() > $ends) {
            delete_option('dem_invasion_active');
            return;
        }
?>

<div id="dem-invasion-container"></div>

<div id="dem-invasion-banner" class="dem-event-banner">
    <button class="dem-banner-close" aria-label="Close invasion alert">×</button>
    ⚠ INVASION ALERT ⚠<br>
    <?php echo $summoner; ?> activated a <?php echo $type; ?> Invasion
    <span id="dem-invasion-timer"></span>
</div>

<!-- SOUND FILES -->
<audio id="dem-click-cog" preload="auto">
<source src="<?php echo plugin_dir_url(__FILE__); ?>clickcog.mp3" type="audio/mpeg">
</audio>

<audio id="dem-click-duck" preload="auto">
<source src="<?php echo plugin_dir_url(__FILE__); ?>clickduck.mp3" type="audio/mpeg">
</audio>

<script>
document.addEventListener("DOMContentLoaded", function(){

const container = document.getElementById("dem-invasion-container");
const banner = document.getElementById("dem-invasion-banner");
const timer = document.getElementById("dem-invasion-timer");

const cogSound = document.getElementById("dem-click-cog");
const duckSound = document.getElementById("dem-click-duck");

const expires = <?php echo $ends*1000;?>;
const img = "<?php echo $image; ?>";

/* detect duck invasion */
const isDuck = img.toLowerCase().includes("duck");

let maxCogs = 25;
let totalSpawned = 0;


/* SAFE SOUND */
function playSound(sound){
    try{
        sound.currentTime = 0;
        sound.play();
    }catch(e){}
}


/* SPAWN COGS / DUCKS */
function spawnCog(){

if(totalSpawned >= 250) return;

let cog = document.createElement("img");

cog.src = img;
cog.className = "dem-cog";

/* random size */
let size = 60 + Math.random()*40;
cog.style.width = size + "px";

/* random position */
cog.style.left = Math.random()*100 + "vw";

/* random fall speed */
let fallSpeed = 5 + Math.random()*6;

/* random spin multiplier */
let spinAmount = 360 + Math.random()*1080;

cog.style.setProperty('--spin', spinAmount + "deg");

cog.style.animation = `demFallSpin ${fallSpeed}s linear`;

container.appendChild(cog);

totalSpawned++;


/* CLICK EVENT */
cog.addEventListener("click",function(e){

if(cog.classList.contains("dem-hit")) return;

cog.classList.add("dem-hit");

/* PLAY CORRECT SOUND */
if(isDuck){
playSound(duckSound);
}else{
playSound(cogSound);
}

fetch("<?php echo admin_url('admin-ajax.php'); ?>?action=dem_hit_cog")
.then(r=>r.json())
.then(data=>{

showReward(e.clientX, e.clientY, data.beans);

cog.classList.add("dem-destroy");

setTimeout(()=>{
cog.remove();
},350);

});

});


cog.addEventListener("animationend",function(){

if(Math.random() < .35){
cog.style.animation = "none";
cog.style.bottom = "0px";
}else{
cog.remove();
}

});

}


/* FLOATING REWARD */
function showReward(x,y,amount){

let reward = document.createElement("div");

reward.className = "dem-reward";
reward.innerText = "+"+amount+" 🍬";

reward.style.left = x+"px";
reward.style.top = y+"px";

document.body.appendChild(reward);

setTimeout(()=>{
reward.remove();
},1200);

}


/* SPAWN LOOP */
setInterval(()=>{

if(container.children.length < maxCogs){
spawnCog();
}

},600);


/* BANNER STACK */
let topOffset = 0;

document.querySelectorAll('.dem-event-banner').forEach(b => {

if (b !== banner) {
topOffset += b.offsetHeight;
}

});

banner.style.top = topOffset + "px";


/* TIMER */
function updateTimer(){

const diff = expires - Date.now();

if(diff <= 0){
banner.remove();
return;
}

const mins = Math.floor(diff/1000/60);

timer.innerText = ` (${mins}m remaining)`;

}

updateTimer();
setInterval(updateTimer,60000);

});
</script>


<style>

#dem-invasion-container {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 9998;
    overflow: hidden;
}

.dem-cog {
    position: absolute;
    top: -120px;
    pointer-events: auto;
    cursor: pointer;
    transition: transform .15s;
}

.dem-cog:hover {
    transform: scale(1.1);
}

.dem-hit {
    transform: scale(.85);
    filter: brightness(1.6);
}

.dem-destroy {
    animation: demExplode .35s forwards;
}

/* FALL + SPIN COMBINED */
@keyframes demFallSpin {
    0% {
        transform: translateY(-120px) rotate(0deg);
    }
    100% {
        transform: translateY(110vh) rotate(var(--spin));
    }
}

@keyframes demExplode {
    0% {
        transform: scale(1);
        opacity: 1;
    }
    100% {
        transform: scale(1.8);
        opacity: 0;
    }
}

/* FLOATING REWARD */
.dem-reward {
    position: fixed;
    color: #00ff88;
    font-weight: bold;
    font-size: 20px;
    pointer-events: none;
    z-index: 10000;
    animation: demRewardFloat 1.2s forwards;

    /* 👇 stronger outline + glow */
    text-shadow:
        -1px -1px 0 #000,
         1px -1px 0 #000,
        -1px  1px 0 #000,
         1px  1px 0 #000,
         0 0 6px rgba(0,0,0,.8);
}

@keyframes demRewardFloat {
    0% {
        transform: translate(-50%, 0);
        opacity: 1;
    }
    100% {
        transform: translate(-50%, -80px);
        opacity: 0;
    }
}

/* ── Banner & Close Button ──────────────────────────────────────── */
#dem-invasion-banner {
    position: relative;               /* required for absolute close button */
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    background: #2b0000;
    color: #fff;
    text-align: center;
    padding: 10px 50px 10px 10px;     /* right padding for close button */
    z-index: 9999;
    font-weight: bold;
    box-sizing: border-box;
}

.dem-banner-close {
    position: absolute;
    top: 50%;
    right: 12px;
    transform: translateY(-50%);
    background: rgba(0,0,0,0.5);
    color: white;
    border: none;
    border-radius: 50%;
    width: 28px;
    height: 28px;
    font-size: 20px;
    line-height: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    opacity: 0.85;
    transition: opacity 0.2s, background 0.2s;
    z-index: 2;
}

.dem-banner-close:hover {
    opacity: 1;
    background: rgba(0,0,0,0.8);
}

.dem-event-banner.hidden {
    display: none !important;
    opacity: 0;
    height: 0;
    padding: 0 !important;
    margin: 0 !important;
    overflow: hidden;
    transition: all 0.4s ease-out;
    pointer-events: none;
}

/* Mobile adjustments */
@media (max-width: 620px) {
    #dem-invasion-banner {
        padding: 8px 45px 8px 8px;
        font-size: 0.95em;
    }
    .dem-banner-close {
        right: 8px;
        width: 26px;
        height: 26px;
        font-size: 18px;
    }
}

@media (max-width: 380px) {
    #dem-invasion-banner {
        padding: 6px 40px 6px 6px;
        font-size: 0.9em;
    }
    .dem-banner-close {
        right: 6px;
        width: 24px;
        height: 24px;
        font-size: 16px;
    }
}

</style>

<?php
}


/* REWARD PLAYER */

public function reward_player(){

$amount = rand(2,12);

if(is_user_logged_in()){

$user = get_current_user_id();

if(function_exists('mycred_add')){

mycred_add(
'cog_click',
$user,
$amount,
'Cog defeated during invasion',
0,
[],
'mycred_jellybean'
);

}

}

wp_send_json(['beans'=>$amount]);

}

}