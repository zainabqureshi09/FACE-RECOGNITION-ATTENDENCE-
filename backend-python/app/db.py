import os
import aiomysql

POOL = None


async def init_db():
    global POOL
    if POOL is None:
        POOL = await aiomysql.create_pool(
            host=os.getenv("DB_HOST", "localhost"),
            port=int(os.getenv("DB_PORT", "3306")),
            user=os.getenv("DB_USER", "root"),
            password=os.getenv("DB_PASSWORD", ""),
            db=os.getenv("DB_NAME", "attendance"),
            autocommit=True,
            minsize=1,
            maxsize=10,
        )


async def get_conn():
    if POOL is None:
        await init_db()
    return POOL
