import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';

export interface FeatureAttribution {
  feature: string;
  value: number;
  contribution: number;
}

export interface PredictionResponse {
  prediction: string | number;
  task: string;
  probabilities?: number[];
  classes?: string[];
  severity_score?: number;
  severity_level?: string;
  explanation?: string;
  attributions?: FeatureAttribution[];
  recommendation?: string;
  disclaimer?: string;
}

@Injectable({ providedIn: 'root' })
export class PredictionService {
  private http = inject(HttpClient);

  predict(payload: Record<string, string | number>): Observable<PredictionResponse> {
    return this.http.post<PredictionResponse>('http://localhost:5000/predict', payload);
  }
}
