// Avatar para las listas que arma el JavaScript (Saray): el mismo dibujo de <x-avatar>.
//
//   const el = crearAvatar({ nombre, colorAvatar, fotoUrl }, { tamano: 'md', usuarioId: 5 });
//
// Con usuarioId lleva el punto de presencia (data-presencia-de) y presencia.js lo mantiene al día.
// Todo se pone como texto o atributo: nunca HTML que venga de la API.

const RELLENOS = { limon: 'fill-limon', rosa: 'fill-rosa', menta: 'fill-menta', cielo: 'fill-cielo' };

const TAMANOS = {
    sm: ['size-9', 'size-2.5 border-2'],
    md: ['size-12', 'size-3 border-2'],
    lg: ['size-16', 'size-4 border-[3px]'],
};

const SVG = 'http://www.w3.org/2000/svg';

function mancha(color) {
    const svg = document.createElementNS(SVG, 'svg');
    svg.setAttribute('viewBox', '0 0 48 48');
    svg.setAttribute('class', 'size-full');
    svg.setAttribute('aria-hidden', 'true');

    const forma = document.createElementNS(SVG, 'path');
    forma.setAttribute('class', RELLENOS[color] ?? RELLENOS.limon);
    forma.setAttribute('d', 'M23 2.5c9.5-.8 19 4.3 21.6 13.4 2.5 8.6-1.2 18.4-8.9 23.6-7.6 5.2-18.5 6.6-26.2.6C2.5 34.9.6 25.4 3.2 17.4 5.8 9.2 13.6 3.3 23 2.5Z');
    svg.append(forma);

    for (const [cx, cy, rx, ry, giro] of [[24.5, 20.5, 2.4, 3.4, -8], [32, 21.2, 2.2, 3.2, -5]]) {
        const ojo = document.createElementNS(SVG, 'ellipse');
        Object.entries({ cx, cy, rx, ry, class: 'fill-tinta', transform: `rotate(${giro} ${cx} ${cy})` })
            .forEach(([nombre, valor]) => ojo.setAttribute(nombre, valor));
        svg.append(ojo);
    }

    return svg;
}

/** Solo direcciones http(s) o rutas del mismo sitio: se descarta javascript:, data:… */
function urlSegura(valor) {
    if (typeof valor !== 'string' || valor === '') return null;

    try {
        const url = new URL(valor, location.origin);

        return url.protocol === 'http:' || url.protocol === 'https:' ? url.href : null;
    } catch {
        return null;
    }
}

export function crearAvatar({ nombre = '', colorAvatar = 'limon', fotoUrl = null } = {}, { tamano = 'md', usuarioId = null } = {}) {
    const [caja, punto] = TAMANOS[tamano] ?? TAMANOS.md;

    const avatar = document.createElement('span');
    avatar.className = `relative inline-block shrink-0 ${caja}`;
    avatar.setAttribute('role', 'img');
    avatar.setAttribute('aria-label', nombre);

    const foto = urlSegura(fotoUrl);

    if (foto) {
        const imagen = document.createElement('img');
        imagen.src = foto;
        imagen.alt = '';
        imagen.className = 'size-full rounded-full object-cover';
        avatar.append(imagen);
    } else {
        avatar.append(mancha(colorAvatar));
    }

    if (usuarioId !== null) {
        avatar.dataset.presenciaDe = usuarioId;

        const indicador = document.createElement('span');
        indicador.dataset.presencia = '';
        indicador.className = `absolute right-0 bottom-0 rounded-full border-papel bg-borde ${punto}`;
        avatar.append(indicador);
    }

    return avatar;
}
