import io
import os
import json
import datetime
from typing import List, Tuple, Optional

import numpy as np
from PIL import Image
import face_recognition

from . import db, schemas

FACE_THRESHOLD = float(os.getenv("FACE_THRESHOLD", "0.5"))


async def _load_image(image_bytes: bytes) -> np.ndarray:
    image = Image.open(io.BytesIO(image_bytes)).convert("RGB")
    return np.array(image)


async def _get_face_encoding(image_bytes: bytes) -> Optional[np.ndarray]:
    img = await _load_image(image_bytes)
    locations = face_recognition.face_locations(img)
    if not locations:
        return None
    encodings = face_recognition.face_encodings(img, known_face_locations=locations)
    return encodings[0] if encodings else None


async def _fetch_all_encodings(conn) -> List[Tuple[int, np.ndarray]]:
    async with conn.acquire() as c:
        async with c.cursor() as cur:
            await cur.execute("SELECT id, face_encoding FROM users WHERE face_encoding IS NOT NULL")
            rows = await cur.fetchall()
    result = []
    for uid, enc_str in rows:
        try:
            arr = np.array(json.loads(enc_str), dtype="float32")
            result.append((uid, arr))
        except Exception:
            continue
    return result


async def register_face(user_id: int, image_bytes: bytes, filename: str) -> schemas.FaceRegisterResponse:
    encoding = await _get_face_encoding(image_bytes)
    if encoding is None:
        return schemas.FaceRegisterResponse(success=False, message="No face detected")

    enc_str = json.dumps(encoding.tolist())
    images_dir = os.getenv("FACE_IMAGES_DIR", "face_images")
    os.makedirs(images_dir, exist_ok=True)
    image_path = os.path.join(images_dir, f"user_{user_id}_{datetime.datetime.utcnow().timestamp()}.jpg")
    with open(image_path, "wb") as f:
        f.write(image_bytes)

    pool = await db.get_conn()
    async with pool.acquire() as conn:
        async with conn.cursor() as cur:
            await cur.execute(
                "UPDATE users SET image_path=%s, face_encoding=%s WHERE id=%s",
                (image_path, enc_str, user_id),
            )

    return schemas.FaceRegisterResponse(success=True, message="Face registered", image_path=image_path)


async def verify_face(image_bytes: bytes) -> schemas.FaceVerifyResponse:
    encoding = await _get_face_encoding(image_bytes)
    if encoding is None:
        return schemas.FaceVerifyResponse(success=False, message="No face detected")

    pool = await db.get_conn()
    encodings = await _fetch_all_encodings(pool)
    if not encodings:
        return schemas.FaceVerifyResponse(success=False, message="No registered faces")

    known_ids = [e[0] for e in encodings]
    known_encs = [e[1] for e in encodings]

    distances = face_recognition.face_distance(known_encs, encoding)
    best_idx = int(np.argmin(distances))
    best_distance = float(distances[best_idx])
    confidence = float(1.0 - min(best_distance, 1.0))

    if confidence < FACE_THRESHOLD:
        return schemas.FaceVerifyResponse(success=False, message="Face not recognized", confidence=confidence)

    user_id = known_ids[best_idx]
    return schemas.FaceVerifyResponse(success=True, message="Face recognized", user_id=user_id, confidence=confidence)


async def mark_attendance(image_bytes: bytes) -> schemas.FaceAttendanceResponse:
    verify_res = await verify_face(image_bytes)
    if not verify_res.success or not verify_res.user_id:
        return schemas.FaceAttendanceResponse(success=False, message=verify_res.message, confidence=verify_res.confidence)

    user_id = verify_res.user_id
    now = datetime.datetime.utcnow()
    date_str = now.date().isoformat()
    time_str = now.time().strftime("%H:%M:%S")

    pool = await db.get_conn()
    async with pool.acquire() as conn:
        async with conn.cursor() as cur:
            await cur.execute(
                "INSERT INTO attendance (user_id, method, date, time, status, created_at) VALUES (%s,%s,%s,%s,%s,%s)",
                (user_id, "face", date_str, time_str, "present", now),
            )

    return schemas.FaceAttendanceResponse(
        success=True,
        message="Attendance marked via face",
        user_id=user_id,
        confidence=verify_res.confidence,
        date=date_str,
        time=time_str,
    )
