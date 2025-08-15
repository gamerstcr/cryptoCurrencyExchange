function GET(parameterName) {
    var result = null,
    tmp = [];
    location.search
    .substr(1)
    .split("&")
    .forEach(function (item) {
        tmp = item.split("=");
        if (tmp[0] === parameterName) result = decodeURIComponent(tmp[1]);
    });
    return result;
}

function clearGetParams() {
    const url = window.location.href;

    const newUrl = url.replace(/\?.*$/, "");

    window.location.href = newUrl;
}  