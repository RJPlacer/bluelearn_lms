function preventSubmit(event) {
    event.preventDefault();
}

const editProfileButton = document.getElementById('edit_profile_btn');
const personalInfo = document.getElementById('personal_info_table');
const saveProfileButton = document.getElementById('saveBtn');
if (editProfileButton && personalInfo && saveProfileButton) {
    const fields = personalInfo.querySelectorAll('input:disabled:not([readonly]), select:disabled');
    editProfileButton.addEventListener('click', () => {
        const editing = saveProfileButton.disabled;
        fields.forEach(field => { field.disabled = !editing; });
        saveProfileButton.disabled = !editing;
        personalInfo.style.backgroundColor = editing ? '#fff' : '';
        personalInfo.style.opacity = editing ? '1' : '';
        editProfileButton.textContent = editing ? 'Disable editing' : 'Edit profile';
    });
}

function displayMenu() {
  var x = document.getElementById("menuDivID");
  var y = document.getElementsByClassName("menuNav");
  var z = document.getElementById("current_c");
  if (x.style.height === "0vh") {
    x.style.height = "90vh";
    z.style.position = "relative";
    for (let i=0; i<y.length; i++) {
        y[i].style.opacity = "1";
        y[i].style.transition = "opacity 0.8s";
    }
  } else {
    x.style.height = "0vh";
    z.style.position = "absolute";
    for (let i=0; i<y.length; i++) {
        y[i].style.opacity = "0";
        y[i].style.transition = "opacity 0.8s";
    }
  }
}

document.getElementById('custom-file-input')?.addEventListener('change', function () {
const file = this.files[0];
if (file) {
    const reader = new FileReader();
    reader.onload = function (event) {
    const img = document.getElementById('profile_holder');
    img.src = event.target.result; // Set the image source to the file data
    img.style.display = 'block'; // Make the image visible
    };
    reader.readAsDataURL(file); // Read the file as a data URL
}
});

function zoom_image() {
    document.getElementById('blackbg').style.display = 'block';
    document.getElementById('profile_zoomed').style.display = 'block';
    document.getElementById('center_image_div').style.display = 'flex';
}

function exit_zoom() {
    document.getElementById('blackbg').style.display = 'none';
    document.getElementById('profile_zoomed').style.display = 'none';
    document.getElementById('center_image_div').style.display = 'none';
}

const changeBgButton = document.getElementById("darkmode_btn");
const fileInput = document.getElementById('custom-file-input');
// Add a click event to change the background color
changeBgButton?.addEventListener('click', () => {
    // Add the 'dynamic-bg' class to the file input
    if (!fileInput) return;
    fileInput.classList.add('dynamic_bg');
    fileInput.style.color = "white";
});

// charcoal 3A3A3A, dark blue gray 2C3E50, almost black 1A1A1A profile_holder custom-file-input
function changeColor(mode) {
    const div = document.querySelector('.headerDiv');
    const img_border = document.getElementById('profile_holder');
    const maindiv = document.querySelector('.currentContent');
    const labels = document.getElementsByClassName('labels');
    const subtitle = document.getElementsByClassName('subtitle');
    const title = document.querySelector('.title');
    const label = document.getElementById("bglabel");
    const save = document.getElementById("saveBtn");
    const uploadbtn = document.getElementById("uploadfile");
    if (mode == "dark") {
        div.style.backgroundColor = "#1A1A1A";
        div.style.boxShadow = "0px 5px 10px white";
        for (let i=0; i<labels.length; i++) {  
            labels[i].style.color = "white";
        }
        for (let i=0; i<subtitle.length; i++) {
            subtitle[i].style.color = "white";
        }
        img_border.style.border = "2px solid black";
        maindiv.style.backgroundColor = "#3A3A3A";
        save.style.backgroundColor = "black";
        save.style.color = "white";
        title.style.color = "white";
        uploadbtn.style.backgroundColor = "lightgray";
        uploadbtn.style.color = "black";
        label.style.color = "white";
    }

    
}

document.addEventListener('click', function(event) {
    const menu = document.querySelector('#profileDivID');
    const button = document.querySelector('.profileBtn');
    if(menu && button && !button.contains(event.target) && !menu.contains(event.target)) {
        menu.classList.remove('show');
    }
});

function showProfileOptions() {
    const menunav = document.querySelector("#profileDivID");
    menunav?.classList.toggle('show');
}
