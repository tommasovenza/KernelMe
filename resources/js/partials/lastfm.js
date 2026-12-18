const url = window.location.href
const recentTracksBtn = document.querySelector('#recent-tracks')
const last7DaysBtn = document.querySelector('#last-7-days')
const last30DaysBtn = document.querySelector('#last-30-days')
const topArtistBtn = document.querySelector('#top-artist')
const topAlbumBtn = document.querySelector('#top-album')
const outputDom = document.querySelector('#showTracks')

// messages shown when a list comes back empty
const emptyMessages = {
    recenttracks: 'No recent listens found.',
    topartists:
        'Top artists are not available yet: charts are updated once a day. Check back later.',
    topalbums:
        'Top albums are not available yet: charts are updated once a day. Check back later.'
}

async function passingDataToBackend(artists) {
    // endpoint for fetching artist
    const backendRoute = '/fetch-artists-images'
    // creating strings for fetching data later from backend
    const stringArtists = artists.join(',')
    // get response
    const response = await fetch(
        `${backendRoute}?artists=${encodeURIComponent(stringArtists)}`,
        { headers: { Accept: 'application/json' } }
    )
    // images are optional: a failure here must not break the list
    if (!response.ok) {
        throw new Error(`Artist images request failed (HTTP ${response.status})`)
    }
    // get data
    const data = await response.json()
    // return data
    return data
}

// show an info or error message in place of the list
function showMessage(text, type = 'info') {
    outputDom.innerHTML = ''
    const message = document.createElement('p')
    message.textContent = text
    message.className =
        type === 'error'
            ? 'mt-6 rounded-md border border-red-500 px-4 py-3 text-sm text-red-500'
            : 'mt-6 rounded-md border border-blue-500 px-4 py-3 text-sm'
    outputDom.appendChild(message)
}

// functions
async function callBackend(endpoint) {
    // trim
    const cleanEndpoint = endpoint.trim()
    // show animation
    showSpinner()
    try {
        // get response (ask Laravel for JSON errors, not HTML pages)
        const response = await fetch(cleanEndpoint, {
            headers: { Accept: 'application/json' }
        })
        // read body as JSON when possible
        const data = await response.json().catch(() => null)

        if (!response.ok) {
            // server error: use the backend message if there is one
            const reason =
                data?.error ||
                (response.status === 429
                    ? 'Too many requests: wait a minute and try again.'
                    : `The server answered with an error (HTTP ${response.status}).`)
            showMessage(`Could not load listening data. ${reason}`, 'error')
        } else if (!data) {
            showMessage('Could not load listening data: invalid response from the server.', 'error')
        } else {
            // Process Data
            await processData(data)
        }
    } catch (error) {
        // network down, server unreachable, etc.
        console.error(error)
        showMessage(
            'Could not reach the server. Check your connection and try again.',
            'error'
        )
    }
    // remove Animation
    removeSpinner()
}

async function processData(data) {
    // clean html
    outputDom.innerHTML = ''

    // key // pull out keys from data
    const key = Object.keys(data)[0]
    // list inside the response, e.g. data.topartists.artist
    const listField = { recenttracks: 'track', topartists: 'artist', topalbums: 'album' }
    const list = data[key]?.[listField[key]]

    // unknown response shape
    if (!Array.isArray(list)) {
        showMessage('Could not load listening data: unexpected response from the server.', 'error')
        return
    }
    // nothing to show: say why instead of leaving the page blank
    if (list.length === 0) {
        showMessage(emptyMessages[key])
        return
    }

    // if else
    if (key === 'recenttracks') {
        // print
        printRecentTracks(list)
    } else if (key === 'topartists') {
        // print
        await printTopArtistsOrAlbum(list, 'artists')
    } else if (key === 'topalbums') {
        // print
        await printTopArtistsOrAlbum(list)
    }
}

async function printTopArtistsOrAlbum(data, string = '') {
    const artists = []
    // create a new ul
    const newList = document.createElement('ul')
    // loop
    for (const [index, item] of data.entries()) {
        const listItem = document.createElement('li')
        // variables
        const imageUrl = item.image[3]['#text']
        const artistName = item.name
        const playcount = item.playcount
        const url = item.url
        // push artists name
        artists.push(artistName.toLowerCase())
        // printing
        const textContainer = document.createElement('div')
        const image = document.createElement('img')
        textContainer.innerHTML = `
            <div class="counter">N° | <strong>${index + 1}</strong></div>
            <div class="playcount">PlayCount | <strong>${playcount}</strong></div>
            <div class="artist-name"> <a href="${url}"> <strong>${artistName}</strong></a></div>
        `
        setImage(image, imageUrl)
        image.alt = artistName
        image.style.height = '160px'
        image.style.width = '160px'
        image.setAttribute('loading', 'lazy')
        textContainer.classList.add('text-container')
        listItem.classList.add('last-fm-list-style')
        listItem.appendChild(image)
        listItem.appendChild(textContainer)
        newList.appendChild(listItem)
    }
    // appending list item into DOM
    outputDom.appendChild(newList)
    // printing artists
    if (string === 'artists') {
        // call backend to fetch images (keep the list even if this fails)
        let images = {}
        try {
            images = await passingDataToBackend(artists)
        } catch (error) {
            console.warn(error)
        }
        // get all images field
        let fields = document.querySelectorAll('.last-fm-list-style > img')
        // set a counter
        let counter = 0
        // foreach on data
        for (const key in images) {
            // skipping
            if (!Object.hasOwn(images, key)) continue
            // get current image
            const imageUrl = images[key]
            // printing
            if (fields[counter]) setImage(fields[counter], imageUrl)
            // incrementing counter
            counter++
        }
    }
}

function printRecentTracks(recentTracks) {
    // create a new ul
    const newList = document.createElement('ul')
    // loop
    for (const item of recentTracks) {
        const listItem = document.createElement('li')
        const imageUrl = item.image[3]['#text']
        const song = item.name
        const textContainer = document.createElement('div')
        const image = document.createElement('img')
        const album = item.album['#text']
        const artist = item.artist['#text']
        textContainer.innerHTML = `
            <div class="song-name">Song | <strong>${song}</strong></div>
            <div class="artist-name">Artist | <strong>${artist}</strong></div>
            <div class="album-name">Album | <strong>${album}</strong></div>
        `
        setImage(image, imageUrl)
        image.alt = song
        image.style.height = '160px'
        image.style.width = '160px'
        image.setAttribute('loading', 'lazy')
        textContainer.classList.add('text-container')
        listItem.classList.add('last-fm-list-style')
        listItem.appendChild(image)
        listItem.appendChild(textContainer)
        newList.appendChild(listItem)
    }
    outputDom.appendChild(newList)
}

// set an image, hiding it cleanly when there is no URL or it fails to load
function setImage(image, url) {
    image.onerror = () => (image.style.visibility = 'hidden')
    if (url) {
        image.style.visibility = 'visible'
        image.src = url
    } else {
        image.removeAttribute('src')
        image.style.visibility = 'hidden'
    }
}

// ---- Now Playing ----
const nowPlayingDom = document.querySelector('#now-playing')
const NOW_PLAYING_REFRESH_MS = 30000

// fetch what is playing right now and show/hide the box
async function updateNowPlaying() {
    // no box on this page, or tab in background: skip
    if (!nowPlayingDom || document.hidden) return
    try {
        const response = await fetch('/last-fm/now-playing', {
            headers: { Accept: 'application/json' }
        })
        if (!response.ok) {
            throw new Error(`Now playing request failed (HTTP ${response.status})`)
        }
        const data = await response.json()
        renderNowPlaying(data.nowplaying)
    } catch (error) {
        // not critical: hide the box and keep the page working
        console.warn(error)
        renderNowPlaying(null)
    }
}

// build the box with DOM nodes (textContent, no HTML injection)
function renderNowPlaying(track) {
    nowPlayingDom.innerHTML = ''
    if (!track) {
        nowPlayingDom.classList.add('hidden')
        return
    }

    const box = document.createElement(track.url ? 'a' : 'div')
    if (track.url) {
        box.href = track.url
        box.target = '_blank'
        box.rel = 'noopener'
    }
    box.className =
        'mt-6 flex items-center gap-4 rounded-md border border-green-500 p-3 hover:opacity-90'

    const image = document.createElement('img')
    image.alt = track.album || track.name
    image.style.height = '64px'
    image.style.width = '64px'
    image.className = 'rounded'
    setImage(image, track.image)

    const text = document.createElement('div')
    const label = document.createElement('div')
    label.className = 'flex items-center gap-2 text-xs uppercase tracking-wide text-green-500'
    const dot = document.createElement('span')
    dot.className = 'inline-block h-2 w-2 rounded-full bg-green-500 animate-pulse'
    label.append(dot, 'Now playing')

    const song = document.createElement('div')
    song.className = 'font-semibold'
    song.textContent = track.name

    const details = document.createElement('div')
    details.className = 'text-sm opacity-80'
    details.textContent = track.album ? `${track.artist} · ${track.album}` : track.artist

    text.append(label, song, details)
    box.append(image, text)
    nowPlayingDom.appendChild(box)
    nowPlayingDom.classList.remove('hidden')
}

function showSpinner() {
    document.querySelector('.spinner').classList.add('show')
}

function removeSpinner() {
    document.querySelector('.spinner').classList.remove('show')
}

function init() {
    // listeners
    recentTracksBtn.addEventListener('click', () => {
        callBackend('/last-fm/recent-tracks')
    })
    last7DaysBtn.addEventListener('click', () => callBackend('/last-7-days'))
    last30DaysBtn.addEventListener('click', () => callBackend('/last-30-days'))
    topArtistBtn.addEventListener('click', () => callBackend('/top-artist'))
    topAlbumBtn.addEventListener('click', () => callBackend('/top-album'))

    // set timeout
    setTimeout(() => callBackend('/last-fm/recent-tracks'), 100)

    // now playing: load now, refresh periodically and when the tab becomes visible again
    updateNowPlaying()
    setInterval(updateNowPlaying, NOW_PLAYING_REFRESH_MS)
    document.addEventListener('visibilitychange', updateNowPlaying)
}

// init page
if (url.includes('listens')) {
    init()
}