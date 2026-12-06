import { useCallback, useState } from 'react';
import { useFocusEffect } from 'expo-router';
import { api } from './api';

/** Customer: loads the first (latest) project with full detail. pid param overrides. */
export function useProject(pid) {
  const [project, setProject] = useState(null);
  const [projects, setProjects] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const reload = useCallback(async () => {
    setLoading(true);
    try {
      let id = pid;
      if (!id) {
        const r = await api.get('my/projects');
        setProjects(r.projects);
        id = r.projects[0]?.id;
      }
      setProject(id ? await api.get(`projects/${id}`) : null);
      setError(null);
    } catch (e) {
      setError(e.message);
    } finally {
      setLoading(false);
    }
  }, [pid]);
  useFocusEffect(useCallback(() => { reload(); }, [reload]));
  return { project, projects, loading, error, reload };
}
