import './discovery';
import './booking';
import './places';
import './camera';

for (const link of document.querySelectorAll('.gallery a')) {
    link.onclick = (event) => {
        event.preventDefault();
        const img = document.querySelector('#main-image');
        img.src = link.href;
        img.alt = link.querySelector('img').alt;
    };
}
