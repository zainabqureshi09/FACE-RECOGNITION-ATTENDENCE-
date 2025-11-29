from fastapi import FastAPI, UploadFile, File, HTTPException, Depends
from fastapi.middleware.cors import CORSMiddleware
from . import db, face_service, schemas

app = FastAPI(title="Face Recognition Attendance API")

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],  # adjust in production
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

@app.on_event("startup")
async def startup_event():
    await db.init_db()


@app.post("/register-face", response_model=schemas.FaceRegisterResponse)
async def register_face(payload: schemas.FaceRegisterRequest = Depends(schemas.FaceRegisterRequest.as_form),
                        image: UploadFile = File(...)):
    if image.content_type not in ("image/jpeg", "image/png"):
        raise HTTPException(status_code=400, detail="Invalid image type")
    content = await image.read()
    return await face_service.register_face(user_id=payload.user_id, image_bytes=content, filename=image.filename)


@app.post("/verify-face", response_model=schemas.FaceVerifyResponse)
async def verify_face(image: UploadFile = File(...)):
    if image.content_type not in ("image/jpeg", "image/png"):
        raise HTTPException(status_code=400, detail="Invalid image type")
    content = await image.read()
    return await face_service.verify_face(image_bytes=content)


@app.post("/mark-attendance-face", response_model=schemas.FaceAttendanceResponse)
async def mark_attendance_face(image: UploadFile = File(...)):
    if image.content_type not in ("image/jpeg", "image/png"):
        raise HTTPException(status_code=400, detail="Invalid image type")
    content = await image.read()
    return await face_service.mark_attendance(image_bytes=content)
