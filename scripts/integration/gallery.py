"""Exercise the public image URL and two independent editor sessions."""
import base64
import json
import os
import struct
import urllib.error
import urllib.request
from pathlib import Path
from common import BASE, Client, php


def editor(email, password):
    client = Client()
    client.call('/auth/me')
    client.call('/auth/login', {'email': email, 'password': password})
    return client


def fetch_photo(client, url, status):
    try:
        response = client.op.open(os.environ['TOTAL_TEST_ORIGIN'] + url)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        assert response.status == status, (url, response.status, status)
        assert 'no-store' in response.headers['Cache-Control']
        return response.read()


php('require "php/models/User.php";$db=require "php/db.php";(new User($db))->create("Second Editor","gallery-manager@example.com","gallery-manager-password");$db->prepare("UPDATE users SET role=? WHERE email=?")->execute(["Manager","gallery-manager@example.com"]);')
alice = editor('fixture-owner@example.com', 'fixture-owner-password-123')
bob = editor('gallery-manager@example.com', 'gallery-manager-password')
visitor = Client()
# Minimal real EXIF profile with orientation and GPS latitude/longitude.
exif = base64.b64decode('RXhpZgAATU0AKgAAAAgAAgESAAMAAAABAAYAAIglAAQAAAABAAAAJgAAAAAABAABAAIAAAACTgAAAAACAAUAAAADAAAAXAADAAIAAAACRQAAAAAEAAUAAAADAAAAdAAAAAAAAAAGAAAAAQAAAB4AAAABAAAAAAAAAAEAAAADAAAAAQAAABkAAAABAAAAAAAAAAE=')
jpeg = base64.b64decode(php('$im=new Imagick();$im->newImage(7,3,"blue","JPEG");echo base64_encode($im->getImageBlob());'))
photo = jpeg[:2] + b'\xff\xe1' + struct.pack('>H', len(exif) + 2) + exif + jpeg[2:]
body = b'--gallery\r\nContent-Disposition: form-data; name="file"; filename="session.jpg"\r\nContent-Type: image/jpeg\r\n\r\n' + photo + b'\r\n--gallery--\r\n'
request = urllib.request.Request(BASE+'/media', data=body, headers={
    'X-CSRF-Token': alice.token, 'Content-Type': 'multipart/form-data; boundary=gallery'})
with alice.op.open(request) as response:
    item = json.load(response)['data']
url = item['url']
assert not Path('public' + url).exists()
assert (item['width'], item['height']) == (3, 7)
fetch_photo(visitor, url, 404)
clean = fetch_photo(alice, url, 200)
assert clean.startswith(b'\xff\xd8') and b'Exif\x00\x00' not in clean
payload = {'title':'Gallery', 'slug':'gallery', 'status':'draft', 'details':{},
           'content':[{'type':'image', 'props':{'url':url, 'caption':'Session'}}]}
page = alice.call('/profiles', payload, 'POST', 201)['data']
path = '/profiles/' + str(page['id'])
first = alice.call(path)['data']['edit_token']
second = bob.call(path)['data']['edit_token']
fetch_photo(visitor, url, 404)
published = alice.call(path, {**payload, 'edit_token':first, 'status':'published'}, 'PATCH')['data']
assert fetch_photo(visitor, url, 200) == clean
bob.call(path, {**payload, 'edit_token':second}, 'PATCH', 409)
bob.call(path, payload, 'PATCH', 409)
assert bob.call(path)['data']['edit_token'] == published['edit_token']
alice.call(path, {**payload, 'edit_token':published['edit_token']}, 'PATCH')
fetch_photo(visitor, url, 404)
assert fetch_photo(bob, url, 200) == clean
shared = alice.call('/posts', {**payload, 'title':'Session recap', 'slug':'session-recap', 'status':'published'}, 'POST', 201)['data']
assert fetch_photo(visitor, url, 200) == clean
alice.call('/posts/' + str(shared['id']), method='DELETE')
fetch_photo(visitor, url, 404)
print('Verified private upload, staff preview, GPS removal, upright orientation, publish/unpublish, and conflicting edits.')
